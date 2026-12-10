<?php

namespace App\Services\Onboarding;

use Agent1o1\Inference\AiProviderSettings;
use Agent1o1\Inference\Enums\AiProviderCredentialStatus;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use App\Enums\Onboarding\DiscoverySource;
use App\Enums\Onboarding\JobRole;
use App\Enums\Onboarding\OnboardingStep;
use App\Enums\Workspaces\Role;
use App\Http\Resources\Api\Internal\V1\Billing\PlanResource;
use App\Models\Billing\Plan;
use App\Models\User;
use App\Services\Analytics\ProductAnalytics;
use App\Services\Workspaces\WorkspaceInvitationService;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Str;

class OnboardingService
{
    public function __construct(
        private readonly WorkspaceService $workspaces,
        private readonly WorkspaceInvitationService $invitations,
        private readonly ProductAnalytics $analytics,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function state(User $user): array
    {
        $currentStep = $user->onboarding_current_step ?? OnboardingStep::first();

        $steps = collect(OnboardingStep::cases())->map(fn (OnboardingStep $step) => [
            'key' => $step->value,
            'label' => $step->label(),
            'description' => $step->description(),
            'completed' => $this->isStepCompleted($user, $step, $currentStep),
            'skipped' => $this->isStepSkipped($user, $step),
        ]);

        $percent = (int) round($steps->where('completed', true)->count() / $steps->count() * 100);

        return [
            'dismissed' => $user->onboarding_dismissed_at !== null,
            'discovery_answered' => $user->discovery_source !== null,
            'completed' => $user->hasCompletedOnboarding(),
            'percent' => $percent,
            'current_step' => $currentStep->value,
            'steps' => $steps->all(),
            'meta' => $this->meta($user),
        ];
    }

    /**
     * @param  array<int, string>  $emails
     */
    public function inviteTeam(User $user, array $emails, Role $role, ?string $note): array
    {
        $workspace = $user->currentWorkspace;

        abort_if($workspace === null, 422, 'Create a workspace before inviting your team.');

        foreach ($emails as $email) {
            $this->invitations->invite($workspace, $email, $role, $user);
        }

        $this->advancePast($user, OnboardingStep::InviteTeam);

        return $this->state($user->fresh());
    }

    public function selectRole(User $user, JobRole $role): array
    {
        $user->update(['job_role' => $role]);

        $this->advancePast($user, OnboardingStep::RoleSelection);

        return $this->state($user->fresh());
    }

    public function selectPlan(User $user, string $planSlug): array
    {
        Plan::query()->where('slug', $planSlug)->where('is_active', true)->firstOrFail();

        // Free is the only plan actionable here; paid plans go through Stripe checkout separately.
        $this->advancePast($user, OnboardingStep::ChoosePlan);

        return $this->state($user->fresh());
    }

    /**
     * "How did you find us", asked in the app once the user has had a
     * successful run. It is no longer an onboarding step, so it moves no
     * progress.
     */
    public function submitDiscovery(User $user, DiscoverySource $source): array
    {
        $user->update(['discovery_source' => $source]);

        return $this->state($user->fresh());
    }

    /**
     * Saves that the user finished a step and pressed Continue, so signing in
     * again resumes after it. Steps that exist to collect something must have
     * it: a workspace, a plan.
     */
    public function continue(User $user, OnboardingStep $step): array
    {
        abort_if(
            $step === OnboardingStep::CreateWorkspace && $user->current_workspace_id === null,
            422,
            'Create a workspace before continuing.',
        );

        abort_if(
            $step === OnboardingStep::ChoosePlan && ! $this->isStepCompleted($user, $step, $user->onboarding_current_step ?? OnboardingStep::first()),
            422,
            'Choose a plan before continuing.',
        );

        $this->advancePast($user, $step);

        return $this->state($user->fresh());
    }

    /**
     * Postpones a step: the user moves on and is not sent back to it at the
     * next sign-in, but it stays open (skipped, not completed) so it can be
     * finished later.
     */
    public function skip(User $user, OnboardingStep $step): array
    {
        abort_unless($step->isSkippable(), 422, 'This step cannot be skipped.');

        $skipped = $this->skippedSteps($user);

        if (! in_array($step, $skipped, strict: true)) {
            $user->update(['onboarding_skipped_steps' => $this->toValues([...$skipped, $step])]);
        }

        $this->advancePast($user, $step, keepSkipped: true);

        return $this->state($user->fresh());
    }

    public function complete(User $user): array
    {
        $this->requireAccountSetup($user);

        $alreadyCompleted = $user->hasCompletedOnboarding();

        $user->update(['onboarding_completed_at' => now()]);

        if (! $alreadyCompleted) {
            $this->track($user, 'onboarding_completed');
        }

        return $this->state($user->fresh());
    }

    public function dismiss(User $user): void
    {
        $this->requireAccountSetup($user);

        $alreadyDismissed = $user->onboarding_dismissed_at !== null;

        $user->update(['onboarding_dismissed_at' => now()]);

        if (! $alreadyDismissed) {
            $this->track($user, 'onboarding_dismissed', [
                'step' => ($user->onboarding_current_step ?? OnboardingStep::first())->value,
            ]);
        }
    }

    /**
     * Signup creates no workspace and no plan, so onboarding is where every
     * owner gets both. It cannot be closed, by finishing or by dismissing it,
     * until they have.
     */
    private function requireAccountSetup(User $user): void
    {
        abort_if($user->current_workspace_id === null, 422, 'Create a workspace to finish onboarding.');

        $current = $user->onboarding_current_step ?? OnboardingStep::first();

        abort_unless($this->isStepCompleted($user, OnboardingStep::ChoosePlan, $current), 422, 'Choose a plan to finish onboarding.');
    }

    /**
     * A plan is chosen by picking Free (which moves past the step), or by the
     * workspace holding a subscription or plan grant. A member of someone
     * else's workspace has nothing to choose: the owner pays for it.
     */
    private function hasPlan(User $user): bool
    {
        $workspace = $user->currentWorkspace()->first();

        if ($workspace === null) {
            return false;
        }

        return $workspace->owner_id !== $user->id
            || $workspace->activeSubscription() !== null
            || $workspace->activePlanGrant() !== null;
    }

    /**
     * Whether the member's workspace already runs AI on a key of its own
     * that their calls would use: a working team key, or a working personal
     * key of theirs while the workspace allows personal keys.
     */
    private function hasAiKey(User $user): bool
    {
        if ($user->current_workspace_id === null) {
            return false;
        }

        $personalAllowed = WorkspaceAiKeyPolicy::forWorkspace($user->current_workspace_id)->allow_personal_keys;

        return AiProviderCredential::query()
            ->where('workspace_id', $user->current_workspace_id)
            ->where('validation_status', AiProviderCredentialStatus::Valid->value)
            ->whereIn('execution_provider', app(AiProviderSettings::class)->enabledProviders())
            ->where(fn ($query) => $query
                ->where('scope', ConnectorCredentialScope::Team->value)
                ->when($personalAllowed, fn ($query) => $query->orWhere(fn ($query) => $query
                    ->where('scope', ConnectorCredentialScope::Personal->value)
                    ->where('created_by', $user->id))))
            ->exists();
    }

    private function isStepCompleted(User $user, OnboardingStep $step, OnboardingStep $currentStep): bool
    {
        if ($user->hasCompletedOnboarding()) {
            return true;
        }

        if ($this->isStepSkipped($user, $step)) {
            return false;
        }

        return match ($step) {
            OnboardingStep::CreateWorkspace => $user->current_workspace_id !== null,
            OnboardingStep::RoleSelection => $user->job_role !== null,
            OnboardingStep::ChoosePlan => $this->ordinal($step) < $this->ordinal($currentStep) || $this->hasPlan($user),
            OnboardingStep::ConnectAi => $this->ordinal($step) < $this->ordinal($currentStep) || $this->hasAiKey($user),
            default => $this->ordinal($step) < $this->ordinal($currentStep),
        };
    }

    private function isStepSkipped(User $user, OnboardingStep $step): bool
    {
        return in_array($step, $this->skippedSteps($user), strict: true);
    }

    /**
     * @return array<int, OnboardingStep>
     */
    private function skippedSteps(User $user): array
    {
        return collect($user->onboarding_skipped_steps ?? [])
            ->map(fn (string $value): ?OnboardingStep => OnboardingStep::tryFrom($value))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, OnboardingStep>  $steps
     * @return array<int, string>
     */
    private function toValues(array $steps): array
    {
        return array_values(array_map(fn (OnboardingStep $step): string => $step->value, $steps));
    }

    private function advancePast(User $user, OnboardingStep $step, bool $keepSkipped = false): void
    {
        if (! $keepSkipped && $this->isStepSkipped($user, $step)) {
            $remaining = array_filter($this->skippedSteps($user), fn (OnboardingStep $skipped): bool => $skipped !== $step);
            $user->update(['onboarding_skipped_steps' => $this->toValues($remaining)]);
        }

        $current = $user->onboarding_current_step ?? OnboardingStep::first();
        $target = $this->heldAtAccountSetup($user, $step, $current, $step->next() ?? $step);

        // Only the first time through a step, and only once progress really
        // moves: picking a role saves it and the Continue that follows saves
        // it again, and a later step saved while the workspace step is still
        // open is held back. The last step has nowhere to move, so it counts
        // when it is the current one.
        $movesPast = $this->ordinal($target) > $this->ordinal($current)
            || ($step->next() === null && $step === $current);

        if ($movesPast && $this->ordinal($step) >= $this->ordinal($current)) {
            $this->track($user, $keepSkipped ? 'onboarding_step_skipped' : 'onboarding_step_completed', [
                'step' => $step->value,
                'step_number' => $this->ordinal($step) + 1,
            ]);
        }

        if ($this->ordinal($target) > $this->ordinal($current)) {
            $user->update(['onboarding_current_step' => $target]);
        }
    }

    /**
     * Saved progress means "everything before this is behind me", and a plan
     * counts as chosen once progress is past it. So finishing a later step
     * first (inviting the team, say) must not carry progress over a
     * workspace or plan step that is still open: it stops there instead.
     */
    private function heldAtAccountSetup(User $user, OnboardingStep $step, OnboardingStep $current, OnboardingStep $target): OnboardingStep
    {
        foreach ([OnboardingStep::CreateWorkspace, OnboardingStep::ChoosePlan] as $required) {
            if ($this->ordinal($required) >= $this->ordinal($target)) {
                break;
            }

            $isBehind = $required === $step || $this->ordinal($required) < $this->ordinal($current);
            $isDone = $required === OnboardingStep::CreateWorkspace
                ? $user->current_workspace_id !== null
                : $this->hasPlan($user);

            if (! $isBehind && ! $isDone) {
                return $required;
            }
        }

        return $target;
    }

    /**
     * Onboarding funnel events (see docs/POSTHOG.md), grouped under the
     * workspace once the user has one.
     *
     * @param  array<string, scalar|null>  $properties
     */
    private function track(User $user, string $event, array $properties = []): void
    {
        $this->analytics->capture(
            (string) $user->getKey(),
            $event,
            $properties,
            $user->current_workspace_id !== null ? (string) $user->current_workspace_id : null,
        );
    }

    private function ordinal(OnboardingStep $step): int
    {
        return array_search($step, OnboardingStep::cases(), strict: true);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(User $user): array
    {
        $workspaceName = $this->suggestWorkspaceName($user);

        return [
            'workspace_name_suggestion' => $workspaceName,
            'workspace_slug_suggestion' => $this->workspaces->suggestSlug($workspaceName),
            'plans' => PlanResource::collection(Plan::query()->where('is_active', true)->orderBy('sort_order')->get()),
            'job_roles' => collect(JobRole::cases())->map(fn (JobRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
            ])->all(),
            'discovery_sources' => collect(DiscoverySource::cases())->map(fn (DiscoverySource $source) => [
                'value' => $source->value,
                'label' => $source->label(),
            ])->all(),
            'credential_types' => [],
        ];
    }

    /**
     * What the workspace step's name field starts with, "Ada's Workspace",
     * so a new user can just press Continue. The slug suggestion is made from
     * it, since the workspace's slug is derived from its name on create.
     */
    private function suggestWorkspaceName(User $user): string
    {
        $firstName = Str::of((string) $user->name)->squish()->before(' ')->toString();

        return $firstName === '' ? 'My Workspace' : "{$firstName}'s Workspace";
    }
}
