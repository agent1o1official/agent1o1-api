<?php

namespace App\Services\SuperAdmin\Models\Discovery;

use Agent1o1\Inference\Enums\ModelPriceSource;
use Agent1o1\Inference\Enums\ModelPriceStatus;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelPrice;
use Agent1o1\Inference\Models\ModelRoute;
use App\Enums\Ai\ProviderModelImportOutcome;
use App\Enums\Ai\ProviderModelImportStatus;
use App\Enums\Ai\ProviderModelKind;
use App\Enums\SuperAdmin\SuperAdminAbility;
use App\Jobs\Ai\ImportProviderModelsJob;
use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelImport;
use App\Models\SuperAdmin\SuperAdmin;
use App\Services\Ai\Discovery\CanonicalModelKey;
use App\Services\Ai\Discovery\ProviderModelMatcher;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use App\Services\SuperAdmin\Models\SuperAdminModelPriceService;
use App\Services\SuperAdmin\Models\SuperAdminModelService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Brings discovered models into the catalog. Every catalog, route and price
 * write goes through `SuperAdminModelService` and
 * `SuperAdminModelPriceService`, so the catalog's own rules hold and every
 * change is audited: a created entry starts switched off, a route is only
 * switched on if the platform can run it, and an existing price is never
 * touched (a new one is the provider's list price, unverified).
 *
 * Each model goes in on its own transaction, so one refusal never undoes the
 * others; it is recorded as a failed outcome with the catalog's message.
 *
 * @phpstan-type Options array{mode: string, attach_to: ?string, enable_routes: bool, route_priority: ?int, import_prices: bool, min_plan_id: ?string, include_non_chat: bool, slug_prefix: ?string, slugs: array<string, string>}
 * @phpstan-type Decision array{action: 'create'|'attach'|'skip', reason?: string, slug?: string, catalog?: ?ModelCatalog, planned_slug?: string}
 */
class ProviderModelImporter
{
    public const array MODES = ['auto', 'create', 'attach'];

    public const array SKIP_REASONS = ['already_linked', 'ignored', 'missing', 'not_chat', 'no_match', 'slug_taken_by_other_model', 'route_exists'];

    /**
     * Slugs taken by the catalog, plus those this run has handed out.
     *
     * @var array<string, true>|null
     */
    private ?array $takenSlugs = null;

    /**
     * Entries this run will create (preview) or has created, by canonical key,
     * so a second provider's copy of the same model is attached to it rather
     * than made into a duplicate.
     *
     * @var array<string, string|ModelCatalog> canonical key => planned slug, or the created entry
     */
    private array $createdThisRun = [];

    public function __construct(
        private readonly SuperAdminModelService $models,
        private readonly SuperAdminModelPriceService $prices,
        private readonly ProviderModelMatcher $matcher,
        private readonly ProviderModelSelection $selection,
        private readonly SuperAdminAuditLogger $audit,
    ) {}

    /**
     * The options with every default filled in. Prices are imported by
     * default only for an admin who may set prices.
     *
     * @param  array<string, mixed>  $options
     * @return Options
     */
    public function options(array $options, SuperAdmin $actor): array
    {
        return [
            'mode' => in_array($options['mode'] ?? null, self::MODES, true) ? $options['mode'] : 'auto',
            'attach_to' => $options['attach_to'] ?? null,
            'enable_routes' => (bool) ($options['enable_routes'] ?? false),
            'route_priority' => isset($options['route_priority']) ? (int) $options['route_priority'] : null,
            'import_prices' => (bool) ($options['import_prices'] ?? $actor->hasAbility(SuperAdminAbility::ModelsPrices)),
            'min_plan_id' => $options['min_plan_id'] ?? null,
            'include_non_chat' => (bool) ($options['include_non_chat'] ?? false),
            'slug_prefix' => filled($options['slug_prefix'] ?? null) ? (string) $options['slug_prefix'] : null,
            'slugs' => array_filter((array) ($options['slugs'] ?? []), 'is_string'),
        ];
    }

    /**
     * What an import with these options would do, without writing anything.
     *
     * @param  Collection<int, ProviderModel>  $models
     * @param  Options  $options
     * @return array{total: int, create: list<array<string, mixed>>, attach: list<array<string, mixed>>, skip: list<array<string, mixed>>}
     */
    public function preview(Collection $models, array $options): array
    {
        $this->resetRun();
        $result = ['total' => $models->count(), 'create' => [], 'attach' => [], 'skip' => []];

        foreach ($models as $model) {
            $decision = $this->decide($model, $options);
            $base = ['provider_model_id' => $model->id, 'provider' => $model->provider, 'model_id' => $model->model_id];

            match ($decision['action']) {
                'create' => $result['create'][] = [...$base, 'slug' => $decision['slug'], 'display_name' => $this->displayName($model)],
                'attach' => $result['attach'][] = [...$base, 'catalog' => $decision['catalog'] !== null
                    ? ['id' => $decision['catalog']->id, 'slug' => $decision['catalog']->slug, 'new' => false]
                    : ['id' => null, 'slug' => $decision['planned_slug'], 'new' => true]],
                default => $result['skip'][] = [...$base, 'reason' => $decision['reason']],
            };
        }

        return $result;
    }

    /**
     * Starts an import. A small one runs now; a large one is split into
     * queued chunks, and the returned run is polled for progress.
     *
     * @param  array{ids?: list<string>, filter?: array<string, mixed>}  $selection
     * @param  array<string, mixed>  $options
     */
    public function import(SuperAdmin $actor, array $selection, array $options, string $reason): ProviderModelImport
    {
        $models = $this->selection->resolve($selection);
        $options = $this->options($options, $actor);

        $import = ProviderModelImport::query()->create([
            'super_admin_id' => $actor->getKey(),
            'status' => ProviderModelImportStatus::Queued,
            'options' => $options,
            'selection' => $selection,
            'reason' => $reason,
            'total' => $models->count(),
        ]);

        $ids = $models->pluck('id')->all();

        if (count($ids) <= (int) config('model_discovery.import.sync_threshold', 25)) {
            $this->process($import, $ids);

            return $import->refresh();
        }

        foreach (array_chunk($ids, max(1, (int) config('model_discovery.import.chunk', 50))) as $chunk) {
            ImportProviderModelsJob::dispatch($import->id, $chunk);
        }

        return $import;
    }

    /**
     * Works through one chunk of an import, then closes the run if this was
     * the last of it.
     *
     * @param  list<string>  $providerModelIds
     */
    public function process(ProviderModelImport $import, array $providerModelIds): void
    {
        $this->resetRun();
        $actor = $import->super_admin_id === null ? null : SuperAdmin::query()->find($import->super_admin_id);
        $options = $import->options;
        $reason = "[import {$import->id}] {$import->reason}";

        ProviderModelImport::query()->whereKey($import->id)->whereNull('started_at')->update(['started_at' => now(), 'status' => ProviderModelImportStatus::Running->value]);

        $models = ProviderModel::query()->whereKey($providerModelIds)->orderBy('canonical_key')->orderBy('provider')->get();

        foreach ($providerModelIds as $id) {
            $model = $models->firstWhere('id', $id);

            if ($model === null) {
                $this->record($import, ['provider_model_id' => $id, 'outcome' => ProviderModelImportOutcome::Skipped->value, 'message' => 'No longer staged.']);

                continue;
            }

            $this->record($import, $actor === null
                ? $this->outcome($model, ProviderModelImportOutcome::Failed, message: 'The admin who started this import no longer exists.')
                : $this->importOne($actor, $model, $options, $reason));
        }

        $this->finishIfDone($import, $actor);
    }

    /**
     * @param  Options  $options
     * @return array<string, mixed>
     */
    private function importOne(SuperAdmin $actor, ProviderModel $model, array $options, string $reason): array
    {
        $decision = $this->decide($model, $options);

        if ($decision['action'] === 'skip') {
            return $this->outcome($model, ProviderModelImportOutcome::Skipped, message: $decision['reason']);
        }

        try {
            $catalog = DB::transaction(function () use ($actor, $model, $options, $reason, $decision): ModelCatalog {
                $catalog = $decision['action'] === 'create'
                    ? $this->models->create($actor, $this->catalogFields($model, $decision['slug'], $options), $reason)
                    : ($decision['catalog'] ?? $this->createdThisRun[$model->canonical_key]);

                $this->models->addRoute($actor, $catalog, array_filter([
                    'execution_provider' => $model->provider,
                    'execution_model_id' => $model->model_id,
                    'is_enabled' => $options['enable_routes'],
                    'priority' => $options['route_priority'],
                ], fn (mixed $value): bool => $value !== null), $reason);

                if ($options['import_prices']) {
                    $this->importPrice($actor, $model, $reason);
                }

                $model->forceFill(['model_catalog_id' => $catalog->id])->save();

                return $catalog;
            });
        } catch (HttpException|ValidationException $e) {
            $this->forgetPlannedSlug($decision);

            return $this->outcome($model, ProviderModelImportOutcome::Failed, message: $e instanceof ValidationException ? collect($e->errors())->flatten()->first() : $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $this->forgetPlannedSlug($decision);

            return $this->outcome($model, ProviderModelImportOutcome::Failed, message: 'The catalog could not be changed for this model. See the error log.');
        }

        if ($decision['action'] === 'create') {
            $this->createdThisRun[$model->canonical_key] = $catalog;

            return $this->outcome($model, ProviderModelImportOutcome::Created, $catalog);
        }

        return $this->outcome($model, ProviderModelImportOutcome::Attached, $catalog);
    }

    /**
     * What to do with one model under these options.
     *
     * @param  Options  $options
     * @return Decision
     */
    private function decide(ProviderModel $model, array $options): array
    {
        $skip = match (true) {
            $model->model_catalog_id !== null => 'already_linked',
            $model->ignored_at !== null => 'ignored',
            $model->missing_since !== null => 'missing',
            $model->kind !== ProviderModelKind::Chat && ! $options['include_non_chat'] => 'not_chat',
            default => null,
        };

        if ($skip !== null) {
            return ['action' => 'skip', 'reason' => $skip];
        }

        if ($options['mode'] !== 'create') {
            $target = $options['mode'] === 'attach' && $options['attach_to'] !== null
                ? ModelCatalog::query()->find($options['attach_to'])
                : $this->matcher->suggestionFor($model);

            $planned = $this->createdThisRun[$model->canonical_key] ?? null;

            if ($target === null && $planned !== null && ! ($options['mode'] === 'attach' && $options['attach_to'] !== null)) {
                return $planned instanceof ModelCatalog
                    ? $this->attachTo($model, $planned)
                    : ['action' => 'attach', 'catalog' => null, 'planned_slug' => $planned];
            }

            if ($target !== null) {
                return $this->attachTo($model, $target);
            }

            if ($options['mode'] === 'attach') {
                return ['action' => 'skip', 'reason' => 'no_match'];
            }
        }

        $override = $options['slugs'][$model->id] ?? null;

        if ($override !== null) {
            $override = CanonicalModelKey::slug($override);

            if ($override === '' || isset($this->takenSlugs()[$override])) {
                return ['action' => 'skip', 'reason' => 'slug_taken_by_other_model'];
            }

            $slug = $override;
        } else {
            $slug = $this->uniqueSlug(CanonicalModelKey::slug($model->canonical_key, (string) $options['slug_prefix']) ?: CanonicalModelKey::slug($model->provider.'-model'));
        }

        $this->takenSlugs[$slug] = true;
        $this->createdThisRun[$model->canonical_key] ??= $slug;

        return ['action' => 'create', 'slug' => $slug];
    }

    /**
     * @return Decision
     */
    private function attachTo(ProviderModel $model, ModelCatalog $catalog): array
    {
        $exists = ModelRoute::query()
            ->where('model_catalog_id', $catalog->id)
            ->where('execution_provider', $model->provider)
            ->where('execution_model_id', $model->model_id)
            ->exists();

        return $exists ? ['action' => 'skip', 'reason' => 'route_exists'] : ['action' => 'attach', 'catalog' => $catalog];
    }

    /**
     * @param  Options  $options
     * @return array<string, mixed>
     */
    private function catalogFields(ProviderModel $model, string $slug, array $options): array
    {
        $capabilities = array_filter([
            'context_window' => $model->context_window !== null && $model->context_window >= 1000 ? $model->context_window : null,
            'vision' => $model->capabilities['vision'] ?? null,
            'tool_use' => $model->capabilities['tool_use'] ?? null,
            'reasoning' => $model->capabilities['reasoning'] ?? null,
        ], fn (mixed $value): bool => $value !== null);

        return array_filter([
            'slug' => $slug,
            'display_name' => $this->displayName($model),
            'brand' => Str::limit((string) ($model->brand ?? $model->provider), 60, ''),
            'capabilities' => $capabilities === [] ? null : $capabilities,
            'min_plan_id' => $options['min_plan_id'],
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * The provider's own list price, as an unverified price, when the price
     * book has none for this backend model. An existing price is never
     * touched, and a price borrowed from another provider is never used.
     */
    private function importPrice(SuperAdmin $actor, ProviderModel $model, string $reason): void
    {
        if (! $model->hasReportedPricing()) {
            return;
        }

        if (ModelPrice::query()->where('provider', $model->provider)->where('model_id', $model->model_id)->exists()) {
            return;
        }

        $this->prices->set($actor, [
            'provider' => $model->provider,
            'model_id' => $model->model_id,
            'input_per_mtok' => (float) $model->pricing['input'],
            'output_per_mtok' => (float) $model->pricing['output'],
            'cache_read_per_mtok' => $model->pricing['cache_read'] ?? null,
            'cache_write_per_mtok' => $model->pricing['cache_write'] ?? null,
            'source' => ModelPriceSource::ProviderList->value,
            'status' => ModelPriceStatus::Unverified->value,
            'notes' => 'Imported from the provider list on '.now()->toDateString().'.',
        ], $reason);
    }

    private function displayName(ProviderModel $model): string
    {
        return Str::limit((string) ($model->display_name ?? $model->model_id), 120, '');
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;

        for ($suffix = 2; isset($this->takenSlugs()[$slug]); $suffix++) {
            $slug = substr($base, 0, 72).'-'.$suffix;
        }

        return $slug;
    }

    /**
     * @return array<string, true>
     */
    private function takenSlugs(): array
    {
        return $this->takenSlugs ??= array_fill_keys(ModelCatalog::query()->pluck('slug')->all(), true);
    }

    /**
     * @param  Decision  $decision
     */
    private function forgetPlannedSlug(array $decision): void
    {
        if ($decision['action'] === 'create') {
            unset($this->takenSlugs[$decision['slug']]);
            $this->createdThisRun = array_filter($this->createdThisRun, fn (string|ModelCatalog $entry): bool => $entry !== $decision['slug']);
        }
    }

    private function resetRun(): void
    {
        $this->takenSlugs = null;
        $this->createdThisRun = [];
        $this->matcher->forget();
    }

    /**
     * @return array<string, mixed>
     */
    private function outcome(ProviderModel $model, ProviderModelImportOutcome $outcome, ?ModelCatalog $catalog = null, ?string $message = null): array
    {
        return array_filter([
            'provider_model_id' => $model->id,
            'provider' => $model->provider,
            'model_id' => $model->model_id,
            'outcome' => $outcome->value,
            'model_catalog_id' => $catalog?->id,
            'catalog_slug' => $catalog?->slug,
            'message' => $message,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * Counts one outcome on the run, under a lock, since chunks of the same
     * run may finish side by side.
     *
     * @param  array<string, mixed>  $result
     */
    private function record(ProviderModelImport $import, array $result): void
    {
        $counter = match ($result['outcome']) {
            ProviderModelImportOutcome::Created->value => 'created',
            ProviderModelImportOutcome::Attached->value => 'attached',
            ProviderModelImportOutcome::Failed->value => 'failed',
            default => 'skipped',
        };

        DB::transaction(function () use ($import, $result, $counter): void {
            $row = ProviderModelImport::query()->lockForUpdate()->findOrFail($import->id);
            $results = [...(array) ($row->results ?? []), $result];

            $row->forceFill([
                'processed' => $row->processed + 1,
                $counter => $row->{$counter} + 1,
                'results' => array_slice($results, -ProviderModelImport::MAX_RESULTS),
            ])->save();
        });
    }

    /**
     * Closes the run once every model has been worked through, with one
     * summary audit entry for the whole import.
     */
    private function finishIfDone(ProviderModelImport $import, ?SuperAdmin $actor): void
    {
        $import->refresh();

        if ($import->processed < $import->total || $import->finished_at !== null) {
            return;
        }

        $status = match (true) {
            $import->failed === 0 => ProviderModelImportStatus::Succeeded,
            $import->created + $import->attached > 0 => ProviderModelImportStatus::PartiallyFailed,
            default => ProviderModelImportStatus::Failed,
        };

        $closed = ProviderModelImport::query()->whereKey($import->id)->whereNull('finished_at')->update([
            'status' => $status->value,
            'finished_at' => now(),
        ]);

        if ($closed === 0) {
            return;
        }

        $this->audit->record($actor, 'models.discovery.imported', $import, null, [
            'total' => $import->total,
            'created' => $import->created,
            'attached' => $import->attached,
            'skipped' => $import->skipped,
            'failed' => $import->failed,
            'status' => $status->value,
            'options' => $import->options,
        ], $import->reason);

        $import->refresh();
    }
}
