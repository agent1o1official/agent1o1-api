<?php

namespace Agent1o1\Inference\AiAutomation;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\SourceId;
use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Prompts\AdHocPromptAgent;
use Agent1o1\Inference\WorkspaceModels;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;
use RuntimeException;

/**
 * What every single-turn AI node shares: picking the model (the node's own
 * choice, else the workspace default), routing the call through BYOK and the
 * model catalog, reporting `usage` so the run is metered, and reading a JSON
 * reply back safely.
 *
 * A subclass supplies its instructions and prompt and shapes the output.
 */
abstract class AbstractAiNode implements DeclaresEffect, DeclaresOutputSchema, NodeContract
{
    use DescribedByAttributes;

    /**
     * The longest text an AI node will send, so one runaway value cannot
     * become an enormous provider bill.
     */
    protected const int MAX_TEXT_CHARACTERS = 100000;

    public function __construct(
        private readonly ModelCatalogResolver $modelCatalog,
        private readonly ByokProviderRegistrar $byok,
        private readonly WorkspaceModels $workspaceModels,
    ) {}

    public function category(): string
    {
        return NodeCategory::AiAutomation->value;
    }

    /**
     * The model picker every AI node offers, plus the retired provider and
     * model overrides that older graphs still carry.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function modelFields(): array
    {
        return [
            'model_catalog_slug' => Field::dynamic('Model', 'ai.models', 'Leave empty to use the workspace default model.', allowCustom: false),
            'model_source' => Field::advanced(Field::dynamic('Runs on', 'ai.model_sources', "Leave empty to use the workspace's choice for this model.", dependsOn: ['model_catalog_slug'], allowCustom: false)),
            'model_source_strict' => Field::advanced(Field::boolean('Only this source', 'Fail instead of switching to another source when this one is unavailable.')),
            'provider' => Field::hidden('Legacy provider override; use Model instead.'),
            'model' => Field::hidden('Legacy model override; use Model instead.'),
        ];
    }

    /**
     * The step's own choice of source for its model, or null for the
     * workspace's choice. An id that no longer names a source of this model
     * (the model changed, or the route was removed) is ignored.
     *
     * @param  array<string, mixed>  $config
     */
    private function sourceFor(array $config, ?string $slug): ?SourcePreference
    {
        $source = $config['model_source'] ?? null;

        if (! is_string($source) || $source === '' || $slug === null) {
            return null;
        }

        $index = app(CatalogIndexRepository::class)->get();
        $catalogId = $index->entryIdForSlug($slug);

        return $catalogId === null ? null : SourceId::resolve($source, $index->enabledRoutes($catalogId), (bool) ($config['model_source_strict'] ?? false));
    }

    /**
     * One model call.
     *
     * @param  array<string, mixed>  $config
     * @param  array<int, mixed>  $attachments  files the model reads with the prompt
     * @return array{text: string, usage: array<string, mixed>}
     */
    protected function ask(RunContext $run, array $config, string $instructions, string $prompt, array $attachments = []): array
    {
        $agent = new AdHocPromptAgent($instructions);

        // No model picked and no legacy override: the workspace's default.
        $slug = filled($config['model_catalog_slug'] ?? null)
            ? $config['model_catalog_slug']
            : (filled($config['provider'] ?? null) || filled($config['model'] ?? null) ? null : $this->workspaceModels->default($run->workspaceId())?->slug);

        if ($slug !== null) {
            // The operator's internal models are never offered in the Model
            // field: one written into the config some other way must not run.
            if (ModelCatalog::query()->where('slug', $slug)->where('is_internal', true)->exists()) {
                throw new InvalidArgumentException('This step\'s model isn\'t available. Pick another model.');
            }

            // A step saved before a downgrade must not keep running a model
            // the plan no longer includes.
            $this->workspaceModels->ensurePlanAllows($run->workspaceId(), $slug);

            $provider = $this->modelCatalog->providerChain($slug);
            $model = null;
        } else {
            $provider = $config['provider'] ?? null;
            $model = $config['model'] ?? null;
        }

        [$provider, $model] = $this->byok->apply($provider, $model, $run->workspaceId(), $run->triggeredById(), preference: $this->sourceFor($config, $slug));

        $response = $agent->prompt($prompt, attachments: $attachments, provider: $provider, model: $model);

        return [
            'text' => $response->text,
            // `meta` carries the provider/model that actually served the
            // call, so `CreditMeter` can price it at its real $ cost.
            'usage' => [...$response->usage->toArray(), ...$response->meta->toArray()],
        ];
    }

    /**
     * The provider for an image, speech or transcription call: the
     * platform's default for `$kind` (see `config/ai.php`), on the member's
     * own provider key where they have one, like every text step. These
     * steps have no Model field, so only whose account pays can change.
     *
     * @return string|array<string, null>
     */
    protected function mediaProvider(RunContext $run, string $kind): string|array
    {
        return $this->byok->mediaProvider($kind, $run->workspaceId(), $run->triggeredById());
    }

    /**
     * One model call whose reply is a JSON object.
     *
     * @param  array<string, mixed>  $config
     * @param  array<int, mixed>  $attachments
     * @return array{data: array<string, mixed>, usage: array<string, mixed>}
     */
    protected function askJson(RunContext $run, array $config, string $instructions, string $prompt, array $attachments = []): array
    {
        $reply = $this->ask($run, $config, $instructions."\n\nReply with a single JSON object and nothing else: no prose before or after it and no code fences.", $prompt, $attachments);
        $data = self::decodeJson($reply['text']);

        if ($data === null) {
            throw new RuntimeException('The AI did not return the structured answer this step needs. Run it again, or pick a different model.');
        }

        return ['data' => $data, 'usage' => $reply['usage']];
    }

    /**
     * A JSON object out of a model's reply, tolerating the code fence or the
     * sentence of preamble models add despite being told not to.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJson(string $reply): ?array
    {
        $reply = trim($reply);
        $reply = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $reply));

        $decoded = json_decode($reply, true);

        if (! is_array($decoded)) {
            $start = strpos($reply, '{');
            $end = strrpos($reply, '}');

            $decoded = $start !== false && $end !== false && $end > $start
                ? json_decode(substr($reply, $start, $end - $start + 1), true)
                : null;
        }

        return is_array($decoded) && ! array_is_list($decoded) ? $decoded : null;
    }

    /**
     * A required text value: stringified, trimmed, non-empty and within the
     * size limit.
     *
     * @param  array<string, mixed>  $config
     */
    protected function requiredText(array $config, string $key, string $label): string
    {
        $value = $config[$key] ?? null;
        $text = trim(is_scalar($value) ? (string) $value : (string) json_encode($value));

        if ($text === '') {
            throw new InvalidArgumentException("{$label} is empty, so there is nothing to send to the AI.");
        }

        if (mb_strlen($text) > static::MAX_TEXT_CHARACTERS) {
            throw new InvalidArgumentException("{$label} is too long (".number_format(mb_strlen($text)).' characters; the limit is '.number_format(static::MAX_TEXT_CHARACTERS).'). Shorten it or split it up.');
        }

        return $text;
    }

    /**
     * A list setting as clean strings: trimmed, blanks removed, duplicates
     * dropped.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    protected function cleanList(array $config, string $key): array
    {
        $items = is_array($config[$key] ?? null) ? $config[$key] : preg_split('/[\r\n,]+/', (string) ($config[$key] ?? ''));

        return array_values(array_unique(array_filter(
            array_map(fn (mixed $item): string => trim((string) $item), $items ?: []),
            fn (string $item): bool => $item !== '',
        )));
    }

    /**
     * @return array<string, mixed>
     */
    protected static function usageSchema(): array
    {
        return ['title' => 'Usage', 'description' => 'Tokens used and the model that answered.'];
    }
}
