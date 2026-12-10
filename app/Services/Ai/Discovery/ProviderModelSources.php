<?php

namespace App\Services\Ai\Discovery;

use Agent1o1\Inference\Models\AiEndpoint;
use App\Contracts\Ai\ProviderModelSource;
use App\Services\Ai\Discovery\Sources\AnthropicSource;
use App\Services\Ai\Discovery\Sources\AzureSource;
use App\Services\Ai\Discovery\Sources\BedrockSource;
use App\Services\Ai\Discovery\Sources\EndpointSource;
use App\Services\Ai\Discovery\Sources\GeminiSource;
use App\Services\Ai\Discovery\Sources\OllamaSource;
use App\Services\Ai\Discovery\Sources\OpenAiCompatibleSource;
use App\Services\Ai\Discovery\Sources\OpenRouterSource;

/**
 * Every provider model discovery can list: the `config/model_discovery.php`
 * sources, then one per operator endpoint (an endpoint whose slug is also a
 * configured source is left to the configured one).
 */
class ProviderModelSources
{
    /**
     * @return list<ProviderModelSource>
     */
    public function all(): array
    {
        $sources = [];

        foreach ((array) config('model_discovery.sources', []) as $provider => $config) {
            $source = $this->make((string) $provider, (array) $config);

            if ($source !== null) {
                $sources[$source->provider()] = $source;
            }
        }

        foreach (AiEndpoint::query()->orderBy('slug')->get() as $endpoint) {
            $sources[$endpoint->slug] ??= new EndpointSource($endpoint);
        }

        return array_values($sources);
    }

    public function for(string $provider): ?ProviderModelSource
    {
        foreach ($this->all() as $source) {
            if ($source->provider() === $provider) {
                return $source;
            }
        }

        return null;
    }

    /**
     * The sources the platform can read right now.
     *
     * @return list<ProviderModelSource>
     */
    public function available(): array
    {
        return array_values(array_filter($this->all(), fn (ProviderModelSource $source): bool => $source->isAvailable()));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function make(string $provider, array $config): ?ProviderModelSource
    {
        return match ($config['driver'] ?? null) {
            'openrouter' => new OpenRouterSource($provider, $config),
            'openai_compatible' => new OpenAiCompatibleSource($provider, $config),
            'anthropic' => new AnthropicSource($provider, $config),
            'gemini' => new GeminiSource($provider, $config),
            'ollama' => new OllamaSource($provider, $config),
            'bedrock' => new BedrockSource($provider, $config),
            'azure' => new AzureSource($provider, $config),
            default => null,
        };
    }
}
