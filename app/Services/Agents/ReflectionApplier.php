<?php

namespace App\Services\Agents;

use Agent1o1\Agents\Enums\ReflectionStatus;
use Agent1o1\Agents\Enums\ReflectionType;
use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Models\Reflection;
use Agent1o1\Agents\Models\Skill;
use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Executes an accepted `Reflection`: creates/updates a `Skill` or edits
 * `Agent::instructions` (which `AgentObserver` snapshots into a new
 * `AgentVersion` on save, same as any other instruction edit). Records the
 * change as its own `Run` so it shows up in the agent's history exactly like
 * a self-improvement interaction.
 *
 * `tool_access` reflections have nothing safe to automate: applying one only
 * marks it resolved, a human still has to grant the connector/credential
 * themselves.
 */
class ReflectionApplier
{
    public function apply(Reflection $reflection, ?Authenticatable $actor = null): Reflection
    {
        abort_if($reflection->status->isTerminal(), 422, 'This reflection has already been resolved.');

        if ($reflection->type === ReflectionType::ToolAccess) {
            $reflection->forceFill(['status' => ReflectionStatus::Applied])->save();

            return $reflection->fresh();
        }

        $agent = $reflection->agent;
        $run = $this->openRun($reflection, $agent, $actor);

        try {
            match ($reflection->type) {
                ReflectionType::NewSkill => $this->applyNewSkill($reflection, $agent, $actor),
                ReflectionType::SkillFix => $this->applySkillFix($reflection),
                ReflectionType::InstructionUpdate => $this->applyInstructionUpdate($reflection, $agent),
                ReflectionType::ToolAccess => null, // unreachable: guarded above
            };

            $reflection->forceFill(['status' => ReflectionStatus::Applied, 'applied_run_id' => $run->id])->save();

            $run->markCompleted();
        } catch (Throwable $e) {
            $run->markFailed($e);

            throw $e;
        }

        return $reflection->fresh();
    }

    public function dismiss(Reflection $reflection): Reflection
    {
        abort_if($reflection->status->isTerminal(), 422, 'This reflection has already been resolved.');

        $reflection->forceFill(['status' => ReflectionStatus::Dismissed])->save();

        return $reflection;
    }

    private function applyNewSkill(Reflection $reflection, Agent $agent, ?Authenticatable $actor): void
    {
        $skill = Skill::query()->create([
            'workspace_id' => $agent->workspace_id,
            'name' => $reflection->title,
            'slug' => Str::slug($reflection->title).'-'.Str::random(6),
            'description' => $reflection->rationale,
            'instructions' => $reflection->proposed_prompt,
            'created_by' => $actor?->getAuthIdentifier(),
        ]);

        $agent->skills()->syncWithoutDetaching([$skill->id]);
    }

    private function applySkillFix(Reflection $reflection): void
    {
        $skill = $reflection->targetSkill;

        abort_if($skill === null, 422, 'This reflection has no target skill to update.');
        abort_if($skill->isSynced(), 422, 'This skill is synced from GitHub. Make the change in its repository instead.');

        $skill->update(['instructions' => $reflection->proposed_prompt]);
        $skill->increment('version');
    }

    private function applyInstructionUpdate(Reflection $reflection, Agent $agent): void
    {
        // Triggers `AgentObserver`, which snapshots the prior behavior into a
        // new `AgentVersion`: no need to call `AgentVersioner` directly.
        $agent->update(['instructions' => $reflection->proposed_prompt]);
    }

    private function openRun(Reflection $reflection, Agent $agent, ?Authenticatable $actor): Run
    {
        return $reflection->reflectionRun->runs()->create([
            'workspace_id' => $agent->workspace_id,
            'trigger_type' => 'reflection_apply',
            'input' => ['reflection_id' => $reflection->id],
            'triggered_by' => $actor?->getAuthIdentifier(),
        ])->markRunning();
    }
}
