<?php

namespace Agent1o1\Inference\Database\Factories;

use Agent1o1\Inference\Enums\AiProviderAuthMethod;
use Agent1o1\Inference\Enums\AiProviderCredentialStatus;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A workspace's own key. The workspace is the app's, so give it one:
 * `forWorkspace()` or a `workspace_id`.
 *
 * @extends Factory<AiProviderCredential>
 */
class AiProviderCredentialFactory extends Factory
{
    protected $model = AiProviderCredential::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $apiKey = 'sk-test-'.fake()->uuid();

        return [
            'execution_provider' => 'openai',
            'name' => fake()->words(2, true),
            'data' => ['api_key' => $apiKey],
            'key_hint' => AiProviderCredential::hintFor($apiKey),
            'validation_status' => AiProviderCredentialStatus::Valid,
            'last_validated_at' => now(),
        ];
    }

    public function forWorkspace(Model $workspace): static
    {
        return $this->state(fn (): array => ['workspace_id' => $workspace->getKey()]);
    }

    public function provider(string $provider): static
    {
        return $this->state(fn (): array => ['execution_provider' => $provider]);
    }

    public function personal(Authenticatable $owner): static
    {
        return $this->state(fn (): array => ['scope' => ConnectorCredentialScope::Personal, 'created_by' => $owner->getAuthIdentifier()]);
    }

    /**
     * A one-click connection holding an OAuth access token.
     */
    public function oauth(?string $refreshToken = 'refresh-token', ?Carbon $expiresAt = null): static
    {
        return $this->state(fn (): array => [
            'data' => array_filter(['api_key' => 'oauth-access-token', 'refresh_token' => $refreshToken]),
            'auth_method' => AiProviderAuthMethod::OAuth,
            'token_expires_at' => $expiresAt ?? now()->addHour(),
        ]);
    }

    public function invalid(): static
    {
        return $this->state(fn (): array => ['validation_status' => AiProviderCredentialStatus::Invalid]);
    }

    public function default(): static
    {
        return $this->state(fn (): array => ['is_default' => true]);
    }
}
