<?php

use Agent1o1\Inference\Models\AiEndpoint;
use Agent1o1\Toolbox\Http\Safety\EndpointUrlGuard;
use App\Enums\Ai\ProviderModelKind;
use App\Services\Ai\Discovery\DiscoveredModel;
use App\Services\Ai\Discovery\ProviderModelSources;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
});

/**
 * @return array<string, DiscoveredModel>
 */
function fetchModels(string $provider): array
{
    $models = app(ProviderModelSources::class)->for($provider)->fetch();

    return collect($models)->keyBy('modelId')->all();
}

it('reads OpenRouter with prices per million, capabilities and kinds, without a key', function () {
    config(['ai.providers.openrouter.key' => null]);
    Http::fake(['https://openrouter.ai/api/v1/models' => Http::response(discoveryFixture('openrouter'))]);

    $models = fetchModels('openrouter');
    $haiku = $models['anthropic/claude-haiku-4.5'];

    expect(app(ProviderModelSources::class)->for('openrouter')->isAvailable())->toBeTrue()
        ->and($haiku->brand)->toBe('anthropic')
        ->and($haiku->kind)->toBe(ProviderModelKind::Chat)
        ->and($haiku->contextWindow)->toBe(200000)
        ->and($haiku->maxOutputTokens)->toBe(64000)
        ->and($haiku->capabilities)->toBe(['tool_use' => true, 'vision' => true, 'reasoning' => true, 'structured_output' => true])
        ->and($haiku->pricing)->toBe(['input' => 1.0, 'output' => 5.0, 'cache_read' => 0.1, 'cache_write' => 1.25])
        ->and($haiku->isFree)->toBeFalse()
        ->and($models['meta-llama/llama-3.3-70b-instruct:free']->isFree)->toBeTrue()
        ->and($models['google/gemini-2.5-flash-image']->kind)->toBe(ProviderModelKind::Image);
});

it('reads an OpenAI-style list with the platform key and classifies non-chat ids', function () {
    config(['ai.providers.openai.key' => 'sk-platform-openai']);
    Http::fake(['https://api.openai.com/v1/models' => Http::response(discoveryFixture('openai'))]);

    $models = fetchModels('openai');

    expect($models['gpt-5.1']->kind)->toBe(ProviderModelKind::Chat)
        ->and($models['gpt-5.1']->brand)->toBe('openai')
        ->and($models['gpt-5.1']->contextWindow)->toBeNull()
        ->and($models['gpt-5.1']->pricing)->toBeNull()
        ->and($models['text-embedding-3-small']->kind)->toBe(ProviderModelKind::Embedding)
        ->and($models['whisper-1']->kind)->toBe(ProviderModelKind::Audio)
        ->and($models['omni-moderation-latest']->kind)->toBe(ProviderModelKind::Moderation);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk-platform-openai'));
});

it('reads the optional fields Groq and Together add', function () {
    config(['ai.providers.groq.key' => 'gsk_test', 'ai.providers.together.key' => 'together-test']);
    Http::fake([
        'https://api.groq.com/openai/v1/models' => Http::response(discoveryFixture('groq')),
        'https://api.together.xyz/v1/models' => Http::response(discoveryFixture('together')),
    ]);

    $groq = fetchModels('groq')['llama-3.3-70b-versatile'];
    $together = fetchModels('together');

    expect($groq->contextWindow)->toBe(131072)
        ->and($groq->maxOutputTokens)->toBe(32768)
        ->and($groq->brand)->toBe('meta')
        ->and($together['Qwen/Qwen3-235B-A22B-Instruct']->displayName)->toBe('Qwen3 235B Instruct')
        ->and($together['Qwen/Qwen3-235B-A22B-Instruct']->pricing)->toBe(['input' => 0.2, 'output' => 0.6, 'cache_read' => null, 'cache_write' => null])
        ->and($together['BAAI/bge-large-en-v1.5']->kind)->toBe(ProviderModelKind::Embedding);
});

it('follows Anthropic pages with its own key headers', function () {
    config(['ai.providers.anthropic.key' => 'sk-ant-platform']);
    Http::fake([
        'https://api.anthropic.com/v1/models?limit=1000' => Http::response(discoveryFixture('anthropic-page-1')),
        'https://api.anthropic.com/v1/models?limit=1000&after_id=claude-opus-4-5-20251101' => Http::response(discoveryFixture('anthropic-page-2')),
    ]);

    $models = fetchModels('anthropic');

    expect(array_keys($models))->toBe(['claude-opus-4-5-20251101', 'claude-haiku-4-5-20251001'])
        ->and($models['claude-haiku-4-5-20251001']->displayName)->toBe('Claude Haiku 4.5')
        ->and($models['claude-haiku-4-5-20251001']->brand)->toBe('anthropic');

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'sk-ant-platform') && $request->hasHeader('anthropic-version', '2023-06-01'));
});

it('follows Gemini pages and keeps the key out of the URL', function () {
    config(['ai.providers.gemini.key' => 'AIzaPlatformKey123']);
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000' => Http::response(discoveryFixture('gemini-page-1')),
        'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000&pageToken=page-2' => Http::response(discoveryFixture('gemini-page-2')),
    ]);

    $models = fetchModels('gemini');

    expect($models['gemini-2.5-pro']->kind)->toBe(ProviderModelKind::Chat)
        ->and($models['gemini-2.5-pro']->contextWindow)->toBe(1048576)
        ->and($models['gemini-2.5-pro']->capabilities)->toBe(['reasoning' => true])
        ->and($models['gemini-embedding-001']->kind)->toBe(ProviderModelKind::Embedding);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'AIzaPlatformKey123') && ! str_contains($request->url(), 'AIza'));
});

it('reads an Ollama server only when it is switched on', function () {
    config(['ai.providers.ollama.url' => 'http://ollama.test:11434']);
    Http::fake(['http://ollama.test:11434/api/tags' => Http::response(discoveryFixture('ollama'))]);

    expect(app(ProviderModelSources::class)->for('ollama')->isAvailable())->toBeFalse();

    config(['model_discovery.sources.ollama.enabled' => true]);

    expect(app(ProviderModelSources::class)->for('ollama')->isAvailable())->toBeTrue()
        ->and(fetchModels('ollama')['llama3.2:latest']->brand)->toBe('meta');
});

it('lists an operator endpoint with its own key', function () {
    AiEndpoint::factory()->create(['slug' => 'my-vllm', 'base_url' => 'https://llm.example.com/v1', 'api_key' => 'endpoint-secret']);
    Http::fake(['https://llm.example.com/v1/models' => Http::response(discoveryFixture('endpoint'))]);

    app()->instance(EndpointUrlGuard::class, new class extends EndpointUrlGuard
    {
        protected function resolve(string $host): array|false
        {
            return ['93.184.216.34'];
        }
    });

    expect(fetchModels('my-vllm'))->toHaveKey('my-org/qwen3-32b');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer endpoint-secret'));
});

it('refuses an operator endpoint that points at a private address', function () {
    AiEndpoint::factory()->create(['slug' => 'sneaky', 'base_url' => 'https://10.0.0.5/v1']);

    expect(fn () => fetchModels('sneaky'))->toThrow(RuntimeException::class, 'private or reserved address');

    Http::assertNothingSent();
});

it('is not available without a platform key', function () {
    config(['ai.providers.mistral.key' => null]);

    expect(app(ProviderModelSources::class)->for('mistral')->isAvailable())->toBeFalse();
});

it('reads Bedrock with its API key, leaving out retired models', function () {
    config(['ai.providers.bedrock.key' => 'bedrock-api-key', 'ai.providers.bedrock.region' => 'eu-west-1']);
    Http::fake(['https://bedrock.eu-west-1.amazonaws.com/foundation-models' => Http::response(['modelSummaries' => [
        ['modelId' => 'anthropic.claude-haiku-4-5-20251001-v1:0', 'modelName' => 'Claude Haiku 4.5', 'providerName' => 'Anthropic', 'inputModalities' => ['TEXT', 'IMAGE'], 'outputModalities' => ['TEXT'], 'modelLifecycle' => ['status' => 'ACTIVE']],
        ['modelId' => 'amazon.titan-embed-text-v2:0', 'modelName' => 'Titan Embeddings', 'providerName' => 'Amazon', 'inputModalities' => ['TEXT'], 'outputModalities' => ['EMBEDDING'], 'modelLifecycle' => ['status' => 'ACTIVE']],
        ['modelId' => 'anthropic.claude-v2', 'providerName' => 'Anthropic', 'outputModalities' => ['TEXT'], 'modelLifecycle' => ['status' => 'LEGACY']],
    ]])]);

    $models = fetchModels('bedrock');

    expect(array_keys($models))->toBe(['anthropic.claude-haiku-4-5-20251001-v1:0', 'amazon.titan-embed-text-v2:0'])
        ->and($models['anthropic.claude-haiku-4-5-20251001-v1:0']->brand)->toBe('anthropic')
        ->and($models['anthropic.claude-haiku-4-5-20251001-v1:0']->capabilities)->toBe(['vision' => true])
        ->and($models['amazon.titan-embed-text-v2:0']->kind)->toBe(ProviderModelKind::Embedding);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer bedrock-api-key'));
});

it('reads an Azure OpenAI resource with its api-key header', function () {
    config(['ai.providers.azure.key' => 'azure-secret', 'ai.providers.azure.url' => 'https://acme.openai.azure.com']);
    Http::fake(['https://acme.openai.azure.com/openai/models?api-version=2024-10-21' => Http::response(['data' => [
        ['id' => 'gpt-4.1', 'capabilities' => ['chat_completion' => true, 'embeddings' => false], 'lifecycle_status' => 'generally-available'],
        ['id' => 'text-embedding-3-large', 'capabilities' => ['chat_completion' => false, 'embeddings' => true], 'lifecycle_status' => 'generally-available'],
        ['id' => 'gpt-35-turbo-0301', 'capabilities' => ['chat_completion' => true], 'lifecycle_status' => 'deprecated'],
    ]])]);

    $models = fetchModels('azure');

    expect(array_keys($models))->toBe(['gpt-4.1', 'text-embedding-3-large'])
        ->and($models['gpt-4.1']->kind)->toBe(ProviderModelKind::Chat)
        ->and($models['text-embedding-3-large']->kind)->toBe(ProviderModelKind::Embedding);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('api-key', 'azure-secret'));
});
