<?php

use Agent1o1\Inference\AiProviderSettings;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Enums\ModelPriceStatus;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\AiProviderPause;
use Agent1o1\Inference\Models\ModelPrice;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Inference\ProviderPauses;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;

/*
 * The provider chain `ByokProviderRegistrar::apply()` builds for every
 * combination of key policy, keys, pauses and price enforcement, recorded
 * from the routing code as it was before the model access rebuild. With no
 * source chosen ("Automatic") routing must stay exactly this.
 *
 * Re-record only on purpose: ROUTING_GOLDEN_RECORD=1 php artisan test --filter=GoldenChain
 */

const GOLDEN_FIXTURE = __DIR__.'/../../../Fixtures/routing/golden-chains.json';

/**
 * Every case's result, keyed by a readable description of the case.
 *
 * @return array<string, mixed>
 */
function goldenChainResults(): array
{
    config([
        'ai.providers.openai.key' => 'platform-openai',
        'ai.providers.openrouter.key' => 'platform-openrouter',
        'ai.providers.anthropic.key' => null,
        'billing.model_prices' => [],
    ]);

    ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openrouter', 'model_id' => 'anthropic/claude-x']);
    ModelPrice::factory()->priced(1, 2)->create(['provider' => 'openai', 'model_id' => 'gpt-x', 'status' => ModelPriceStatus::Unverified, 'verified_at' => null]);

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $chains = [
        'catalog' => [['anthropic' => 'claude-x', 'openrouter' => 'anthropic/claude-x', 'openai' => 'gpt-x'], null],
        'bare' => ['openai', null],
        'single' => ['openrouter', 'anthropic/claude-x'],
    ];
    $keySets = [
        'none' => [],
        'team-openrouter' => [['openrouter', 'team']],
        'personal-openrouter' => [['openrouter', 'personal']],
        'team-anthropic' => [['anthropic', 'team']],
        'personal-openai+team-openrouter' => [['openai', 'personal'], ['openrouter', 'team']],
        'invalid-team-openrouter' => [['openrouter', 'invalid']],
    ];

    $results = [];

    foreach ($keySets as $keySetName => $keys) {
        $workspace = app(WorkspaceService::class)->create($owner, ['name' => "Golden {$keySetName}"]);
        $names = [];

        foreach ($keys as [$provider, $kind]) {
            $factory = AiProviderCredential::factory()->forWorkspace($workspace)->provider($provider);
            $factory = match ($kind) {
                'personal' => $factory->personal($member),
                'invalid' => $factory->invalid(),
                default => $factory,
            };
            $credential = $factory->create();
            $names[ByokProviderRegistrar::PREFIX.$credential->id] = "byok:{$provider}:{$kind}";
        }

        foreach (['fallback', 'when_no_key', 'never'] as $usage) {
            foreach ([true, false] as $allowPersonal) {
                foreach ([true, false] as $teamCoversPersonal) {
                    WorkspaceAiKeyPolicy::query()->updateOrCreate(['workspace_id' => $workspace->id], [
                        'platform_usage' => $usage,
                        'allow_personal_keys' => $allowPersonal,
                        'team_keys_cover_personal_assistants' => $teamCoversPersonal,
                    ]);

                    foreach (['none', 'openrouter'] as $paused) {
                        AiProviderPause::query()->delete();

                        if ($paused !== 'none') {
                            AiProviderPause::query()->create(['provider' => $paused, 'reason' => 'golden', 'paused_at' => now()]);
                        }

                        app(ProviderPauses::class)->forget();

                        foreach (['off', 'enforce'] as $enforcement) {
                            config(['billing.price_enforcement' => $enforcement]);

                            foreach ([false, true] as $personalCall) {
                                foreach ($chains as $chainName => [$provider, $model]) {
                                    $case = implode(' | ', [
                                        "keys={$keySetName}", "usage={$usage}", 'personal_keys='.($allowPersonal ? 'on' : 'off'),
                                        'team_covers_personal='.($teamCoversPersonal ? 'on' : 'off'), "paused={$paused}",
                                        "prices={$enforcement}", 'personal_call='.($personalCall ? 'yes' : 'no'), "chain={$chainName}",
                                    ]);

                                    try {
                                        [$resultProvider, $resultModel] = app(ByokProviderRegistrar::class)->apply($provider, $model, $workspace->id, $member->id, $personalCall);
                                        $normalize = fn (string $name): string => $names[$name] ?? $name;
                                        $results[$case] = [
                                            'provider' => is_array($resultProvider)
                                                ? array_map(fn ($key, $value) => [$normalize((string) $key), $value], array_keys($resultProvider), $resultProvider)
                                                : ($resultProvider === null ? null : $normalize($resultProvider)),
                                            'model' => $resultModel,
                                        ];
                                    } catch (Throwable $e) {
                                        $results[$case] = ['exception' => $e::class];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    app(AiProviderSettings::class)->forget();

    return $results;
}

it('routes every case exactly as before the model access rebuild', function () {
    $results = goldenChainResults();

    if (getenv('ROUTING_GOLDEN_RECORD') === '1') {
        file_put_contents(GOLDEN_FIXTURE, json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }

    $expected = json_decode((string) file_get_contents(GOLDEN_FIXTURE), true, flags: JSON_THROW_ON_ERROR);

    expect(count($results))->toBe(count($expected));

    foreach ($expected as $case => $outcome) {
        expect($results[$case] ?? null)->toBe($outcome, "Routing changed for: {$case}");
    }
});
