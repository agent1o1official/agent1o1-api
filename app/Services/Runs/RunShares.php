<?php

namespace App\Services\Runs;

use App\Enums\Billing\Feature;
use App\Enums\Workspaces\AuditAction;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\Runs\RunShare;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Workspaces\AuditLogger;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Makes, changes and revokes a run's public link.
 *
 * Only a top-level workflow run or agent turn can be shared: a loop item or
 * sub-workflow run is part of its parent's result, and shares through it.
 * Each run has at most one link. Sharing again after a revoke reuses the row
 * with a fresh token, so the old link stays dead, and every change is in the
 * workspace's audit log.
 */
class RunShares
{
    public const int TOKEN_LENGTH = 40;

    /**
     * The expiry choices offered, in days. Null: the link doesn't expire.
     *
     * @var list<int>
     */
    public const array EXPIRY_DAYS = [1, 7, 30, 90];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Whether `$run` is something a link can show.
     */
    public function canShare(Run $run): bool
    {
        return $run->parent_run_id === null
            && in_array($run->runnable_type, [(new Workflow)->getMorphClass(), (new AgentSession)->getMorphClass()], true);
    }

    /**
     * Creates the run's link, or updates the one it has. A revoked or expired
     * link gets a new token: the old URL never opens again.
     *
     * @param  array{show_input?: bool, show_output?: bool, show_steps?: bool, show_branding?: bool, expires_in_days?: int|null}  $settings
     *
     * @throws InvalidArgumentException when the run can't be shared
     */
    public function share(Run $run, User $actor, array $settings): RunShare
    {
        if (! $this->canShare($run)) {
            throw new InvalidArgumentException('Only a workflow run or an agent reply can be shared, not a step inside one.');
        }

        $share = $run->share()->first();
        $isNew = $share === null || ! $share->isActive();

        $share ??= new RunShare(['workspace_id' => $run->workspace_id, 'run_id' => $run->id]);

        $values = array_intersect_key($settings, array_flip(['show_input', 'show_output', 'show_steps', 'show_branding']));

        // Only a plan that can remove branding can hide the badge.
        if (($values['show_branding'] ?? true) === false && ! $this->canRemoveBranding($run)) {
            $values['show_branding'] = true;
        }

        $share->fill($values);

        if (array_key_exists('expires_in_days', $settings)) {
            $share->expires_at = $settings['expires_in_days'] === null ? null : now()->addDays((int) $settings['expires_in_days']);
        }

        if ($isNew) {
            $share->forceFill([
                'token' => Str::random(self::TOKEN_LENGTH),
                'created_by' => $actor->id,
                'revoked_at' => null,
                'revoked_reason' => null,
                'view_count' => 0,
                'last_viewed_at' => null,
            ]);

            // A link brought back after it expired starts without the old
            // expiry, unless a new one was picked.
            if (! array_key_exists('expires_in_days', $settings) && $share->expires_at?->isPast()) {
                $share->expires_at = null;
            }
        }

        $share->save();

        $this->audit->record($run->workspace_id, $isNew ? AuditAction::RunShared : AuditAction::RunShareUpdated, $run, [
            'run_share_id' => $share->id,
            'show_input' => $share->show_input,
            'show_output' => $share->show_output,
            'show_steps' => $share->show_steps,
            'expires_at' => $share->expires_at?->toIso8601String(),
        ]);

        return $share;
    }

    /**
     * Takes the link down. A super admin gives a reason, which is kept; the
     * workspace's own revokes are in its audit log.
     */
    public function revoke(RunShare $share, ?string $reason = null): RunShare
    {
        if ($share->revoked_at !== null) {
            return $share;
        }

        $share->forceFill(['revoked_at' => now(), 'revoked_reason' => $reason])->save();

        $this->audit->record($share->workspace_id, AuditAction::RunShareRevoked, $share->run, array_filter([
            'run_share_id' => $share->id,
            'reason' => $reason,
        ]));

        return $share;
    }

    /**
     * The link a token opens, or null for one that is unknown, revoked,
     * expired, or whose run is gone.
     */
    public function findActive(string $token): ?RunShare
    {
        if (strlen($token) !== self::TOKEN_LENGTH || ! ctype_alnum($token)) {
            return null;
        }

        return RunShare::query()->active()->where('token', $token)->with('run')->first();
    }

    public function canRemoveBranding(Run $run): bool
    {
        return (bool) $run->workspace?->currentPlan()?->hasFeature(Feature::RemoveBranding);
    }
}
