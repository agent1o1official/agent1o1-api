<?php

namespace App\Http\Requests\Api\Internal\V1\Agents;

use Agent1o1\Agents\Enums\ActionRisk;
use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListWorkspaceAgentActionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(AgentActionStatus::class)],
            'agent_id' => ['nullable', 'uuid'],
            'effect' => ['nullable', Rule::enum(ActionEffect::class)],
            'risk' => ['nullable', Rule::enum(ActionRisk::class)],
        ];
    }
}
