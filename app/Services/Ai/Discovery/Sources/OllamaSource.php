<?php

namespace App\Services\Ai\Discovery\Sources;

use App\Services\Ai\Discovery\DiscoveredModel;

/**
 * The models pulled onto an Ollama server (`GET /api/tags`), at
 * `config('ai.providers.ollama.url')`.
 */
class OllamaSource extends ConfiguredSource
{
    public function fetch(): array
    {
        $models = $this->request('bearer', $this->key())->get((string) $this->url())->throw()->json('models', []);
        $found = [];

        foreach ((array) $models as $model) {
            $id = $model['name'] ?? $model['model'] ?? null;

            if (! is_array($model) || ! is_string($id) || $id === '') {
                continue;
            }

            $found[] = new DiscoveredModel(
                provider: $this->provider,
                modelId: $id,
                displayName: null,
                brand: $this->guessBrand($id),
                kind: $this->classify($id, null, null),
                raw: $this->trimRaw($model),
            );
        }

        return $found;
    }

    protected function url(): ?string
    {
        $base = $this->config['url'] ?? config('ai.providers.ollama.url');

        return is_string($base) && $base !== '' ? rtrim($base, '/').'/api/tags' : null;
    }
}
