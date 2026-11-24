<?php

namespace App\Services\Ai\Discovery\Sources;

use App\Enums\Ai\ProviderModelKind;
use App\Services\Ai\Discovery\DiscoveredModel;

/**
 * Amazon Bedrock's foundation models (`GET /foundation-models` in the
 * region of `config('ai.providers.bedrock.region')`), read with a Bedrock
 * API key (`AWS_BEARER_TOKEN_BEDROCK`). Signed IAM requests need the AWS
 * SDK, which is not installed, so without an API key the source is
 * unavailable.
 */
class BedrockSource extends ConfiguredSource
{
    public function fetch(): array
    {
        $models = $this->request('bearer', $this->key())->get((string) $this->url())->throw()->json('modelSummaries', []);
        $found = [];

        foreach ((array) $models as $model) {
            if (! is_array($model) || ! is_string($model['modelId'] ?? null) || $model['modelId'] === '') {
                continue;
            }

            if (($model['modelLifecycle']['status'] ?? 'ACTIVE') !== 'ACTIVE') {
                continue;
            }

            $inputs = $this->stringList($model['inputModalities'] ?? null);
            $outputs = $this->stringList($model['outputModalities'] ?? null);

            $found[] = new DiscoveredModel(
                provider: $this->provider,
                modelId: $model['modelId'],
                displayName: is_string($model['modelName'] ?? null) ? $model['modelName'] : null,
                brand: is_string($model['providerName'] ?? null) ? strtolower($model['providerName']) : $this->guessBrand($model['modelId']),
                kind: $this->classify($model['modelId'], $inputs, $outputs, in_array('embedding', $outputs ?? [], true) ? ProviderModelKind::Embedding : null),
                inputModalities: $inputs,
                outputModalities: $outputs,
                capabilities: $inputs === null ? null : ['vision' => in_array('image', $inputs, true)],
                raw: $this->trimRaw($model),
            );
        }

        return $found;
    }

    protected function url(): ?string
    {
        $region = $this->config['region'] ?? config('ai.providers.bedrock.region');

        return $this->config['url'] ?? (is_string($region) && $region !== '' ? "https://bedrock.{$region}.amazonaws.com/foundation-models" : null);
    }
}
