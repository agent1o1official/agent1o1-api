<?php

namespace App\Services\SuperAdmin\Models\Discovery;

use App\Enums\SuperAdmin\SuperAdminAbility;
use App\Models\Ai\ProviderModelImport;
use App\Models\Ai\ProviderModelImportRule;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Applies auto-import rules. After a nightly run, each enabled rule imports
 * the models first seen in that run that match its filter; "Run now" applies
 * a rule to everything that matches today. Imports run as the admin who made
 * the rule, always switched off (a rule never switches a route on), and with
 * prices only if that admin may set prices.
 */
class ProviderModelRuleRunner
{
    public function __construct(
        private readonly ProviderModelFilter $filter,
        private readonly ProviderModelImporter $importer,
    ) {}

    /**
     * @return list<ProviderModelImport>
     */
    public function runAll(CarbonInterface $since): array
    {
        return ProviderModelImportRule::query()
            ->where('is_enabled', true)
            ->orderBy('created_at')
            ->get()
            ->map(fn (ProviderModelImportRule $rule): ?ProviderModelImport => $this->run($rule, $since))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Runs one rule: on models first seen since `$since`, or on everything
     * that matches when it is null. Returns the import it started, if any.
     */
    public function run(ProviderModelImportRule $rule, ?CarbonInterface $since = null): ?ProviderModelImport
    {
        $actor = $rule->superAdmin;

        if ($actor === null) {
            return null;
        }

        $ids = $this->filter->query([...$rule->filter, 'status' => 'available'])
            ->when($since !== null, fn ($query) => $query->where('first_seen_at', '>=', $since))
            ->orderBy('canonical_key')
            ->limit((int) config('model_discovery.import.max_per_request', 1000))
            ->pluck('id')
            ->all();

        $import = null;

        if ($ids !== []) {
            try {
                $import = $this->importer->import($actor, ['ids' => $ids], [
                    ...$rule->options,
                    'enable_routes' => false,
                    'import_prices' => (bool) ($rule->options['import_prices'] ?? false) && $actor->hasAbility(SuperAdminAbility::ModelsPrices),
                ], "Auto-import rule \"{$rule->name}\"");
            } catch (ValidationException) {
                $import = null;
            }
        }

        $rule->forceFill([
            'last_run_at' => now(),
            'last_imported' => count($ids),
            'last_import_id' => $import !== null ? $import->id : $rule->last_import_id,
        ])->save();

        return $import;
    }
}
