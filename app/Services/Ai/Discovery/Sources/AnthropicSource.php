<?php

namespace App\Services\Ai\Discovery\Sources;

use App\Services\Ai\Discovery\DiscoveredModel;

/**
 * Anthropic's `GET /v1/models`, followed page by page (`has_more`,
 * `after_id`).
 */
class AnthropicSource extends ConfiguredSource
{
    public function fetch(): array
    {
        $found = [];
        $after = null;

        for ($page = 0; $page < $this->maxPages(); $page++) {
            $body = $this->request('anthropic', $this->key())
                ->get((string) $this->url(), array_filter(['limit' => 1000, 'after_id' => $after]))
                ->throw()
                ->json();

            foreach ((array) ($body['data'] ?? []) as $model) {
                if (! is_array($model) || ! is_string($model['id'] ?? null) || $model['id'] === '') {
                    continue;
                }

                $found[] = new DiscoveredModel(
                    provider: $this->provider,
                    modelId: $model['id'],
                    displayName: is_string($model['display_name'] ?? null) ? $model['display_name'] : null,
                    brand: $this->fixedBrand() ?? 'anthropic',
                    kind: $this->classify($model['id'], null, null),
                    contextWindow: $this->positiveInt($model['max_input_tokens'] ?? null),
                    maxOutputTokens: $this->positiveInt($model['max_tokens'] ?? null),
                    raw: $this->trimRaw($model),
                );
            }

            $after = $body['last_id'] ?? null;

            if (! ($body['has_more'] ?? false) || ! is_string($after) || $after === '') {
                break;
            }
        }

        return $found;
    }
}
