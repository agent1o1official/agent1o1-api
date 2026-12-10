<?php

namespace Agent1o1\Inference\Access;

use Agent1o1\Inference\Enums\AiProviderCredentialStatus;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Inference\Models\WorkspaceModelPreference;
use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Builds a member's `SeatContext` once and caches it under the workspace's
 * version number, which any change to its keys, key policy or model choices
 * bumps (`bump()`). Kept in memory per request or queue job too. Never
 * caches a secret: keys are read by id when a call uses them.
 */
class SeatContextRepository
{
    private const int TTL_SECONDS = 600;

    /**
     * @var array<string, SeatContext>
     */
    private array $memo = [];

    public function for(string $workspaceId, ?string $userId): SeatContext
    {
        $memoKey = $workspaceId.':'.($userId ?? '-');

        if (isset($this->memo[$memoKey])) {
            return $this->memo[$memoKey];
        }

        try {
            $version = (int) Cache::get($this->versionKey($workspaceId), 0);

            return $this->memo[$memoKey] = Cache::remember(
                "inference:seat:{$memoKey}:{$version}",
                self::TTL_SECONDS,
                fn (): SeatContext => $this->build($workspaceId, $userId),
            );
        } catch (Throwable $e) {
            report($e);

            return $this->memo[$memoKey] = $this->build($workspaceId, $userId);
        }
    }

    /**
     * Makes every cached seat of the workspace stale.
     */
    public function bump(string $workspaceId): void
    {
        $this->memo = array_filter($this->memo, fn (string $key): bool => ! str_starts_with($key, $workspaceId.':'), ARRAY_FILTER_USE_KEY);

        try {
            Cache::increment($this->versionKey($workspaceId)) ?: Cache::forever($this->versionKey($workspaceId), 1);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function build(string $workspaceId, ?string $userId): SeatContext
    {
        $policy = WorkspaceAiKeyPolicy::forWorkspace($workspaceId);

        $credentials = AiProviderCredential::query()
            ->where('workspace_id', $workspaceId)
            ->where('validation_status', AiProviderCredentialStatus::Valid->value)
            ->where(fn ($query) => $query
                ->where('scope', ConnectorCredentialScope::Team->value)
                ->when($userId !== null, fn ($query) => $query->orWhere(fn ($query) => $query
                    ->where('scope', ConnectorCredentialScope::Personal->value)
                    ->where('created_by', $userId))))
            ->get(['id', 'execution_provider', 'scope', 'created_by', 'is_default', 'created_at', 'token_expires_at', 'auth_method'])
            ->sortBy(fn (AiProviderCredential $credential): array => [
                $credential->scope === ConnectorCredentialScope::Personal ? 0 : 1,
                $credential->is_default ? 0 : 1,
                $credential->created_at?->getTimestamp() ?? 0,
            ])
            ->map(fn (AiProviderCredential $credential): CredentialRef => new CredentialRef(
                id: $credential->id,
                provider: $credential->execution_provider,
                personal: $credential->scope === ConnectorCredentialScope::Personal,
                ownerId: $credential->created_by,
                isDefault: (bool) $credential->is_default,
                createdAt: $credential->created_at?->getTimestamp() ?? 0,
                tokenExpiresAt: $credential->isOAuth() ? $credential->token_expires_at?->getTimestamp() : null,
            ))
            ->values()
            ->all();

        $preferences = WorkspaceModelPreference::query()
            ->where('workspace_id', $workspaceId)
            ->get(['model_catalog_id', 'model_route_id', 'own_key_provider', 'strict'])
            ->mapWithKeys(fn (WorkspaceModelPreference $preference): array => [$preference->model_catalog_id => [
                'route_id' => $preference->model_route_id,
                'own_key_provider' => $preference->own_key_provider,
                'strict' => (bool) $preference->strict,
            ]])
            ->all();

        return new SeatContext(
            workspaceId: $workspaceId,
            userId: $userId,
            platformUsage: $policy->platform_usage,
            allowPersonalKeys: (bool) $policy->allow_personal_keys,
            teamKeysCoverPersonalAssistants: (bool) $policy->team_keys_cover_personal_assistants,
            credentials: $credentials,
            preferences: $preferences,
        );
    }

    private function versionKey(string $workspaceId): string
    {
        return "inference:seat:{$workspaceId}:version";
    }
}
