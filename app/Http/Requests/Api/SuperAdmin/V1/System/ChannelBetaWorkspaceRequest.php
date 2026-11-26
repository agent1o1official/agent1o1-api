<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\System;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Validation\Rule;

/**
 * Letting a workspace into a channel's beta, or taking it out: a reason,
 * an optional note, and whether to tell it (`notify`).
 */
class ChannelBetaWorkspaceRequest extends ReasonRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'workspace_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'uuid', 'exists:workspaces,id'],
            'note' => ['sometimes', 'nullable', 'string', 'max:300'],
            'notify' => ['sometimes', Rule::in(SuperAdminChannelSettingsService::NOTIFY_OPTIONS)],
        ];
    }
}
