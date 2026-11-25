<?php

namespace App\Http\Requests\Api\Internal\V1\Agents\Concerns;

use App\Models\Agents\Agent;
use App\Services\Ai\Access\CatalogIndexRepository;
use App\Services\Ai\Access\SourceId;
use App\Services\Ai\Access\SourcePreference;
use App\Services\Ai\WorkspaceModelView;
use Closure;

/**
 * An agent's own choice of where its model runs, sent as
 * `model_source: {source, strict}` with a source id from the picker's
 * `sources[]`, or null for the workspace's choice. Stored as the plain
 * preference (`SourcePreference::toArray()`), so it outlives a change of
 * app key; a source that stops being available later falls back unless
 * strict, like the workspace's own choice.
 */
trait ValidatesModelSource
{
    /**
     * @return array<string, mixed>
     */
    protected function modelSourceRules(): array
    {
        return [
            'model_source' => ['sometimes', 'nullable', 'array:source,strict'],
            'model_source.source' => ['required_with:model_source', 'string', 'max:80', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && $this->resolvedModelSource() === null) {
                    $fail('This source is not offered for the agent\'s model.');
                }
            }],
            'model_source.strict' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @param  array-key|null  $key
     * @return ($key is null ? array<string, mixed> : mixed)
     */
    public function validated($key = null, $default = null): mixed
    {
        $validated = parent::validated();

        if (array_key_exists('model_source', $validated)) {
            $validated['model_source'] = $validated['model_source'] === null ? null : $this->resolvedModelSource()?->toArray();
        }

        return $key === null ? $validated : data_get($validated, $key, $default);
    }

    private function resolvedModelSource(): ?SourcePreference
    {
        $source = $this->input('model_source.source');
        $agent = $this->route('agent');
        $catalogId = $this->input('model_catalog_id', $agent instanceof Agent ? $agent->model_catalog_id : null);

        if (! is_string($source)) {
            return null;
        }

        if ($source === SourceId::AUTOMATIC) {
            return SourcePreference::automatic();
        }

        if (! is_string($catalogId)) {
            return null;
        }

        return SourceId::resolve($source, app(CatalogIndexRepository::class)->get()->enabledRoutes($catalogId), $this->boolean('model_source.strict'))
            ?? $this->unchangedModelSource($agent, $source, $catalogId);
    }

    /**
     * The agent's saved choice when it is sent back as it was, on the same
     * model: a route removed since then must not stop the agent being saved
     * (it runs as Automatic until someone picks again).
     */
    private function unchangedModelSource(mixed $agent, string $source, string $catalogId): ?SourcePreference
    {
        if (! $agent instanceof Agent || $agent->model_catalog_id !== $catalogId) {
            return null;
        }

        $saved = SourcePreference::fromArray($agent->model_source);

        return $saved !== null && WorkspaceModelView::sourceIdFor($saved) === $source
            ? SourcePreference::fromArray([...$saved->toArray(), 'strict' => $this->boolean('model_source.strict')])
            : null;
    }
}
