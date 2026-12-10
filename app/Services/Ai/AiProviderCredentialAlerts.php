<?php

namespace App\Services\Ai;

use Agent1o1\Inference\AiProviderKeyChecker;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Notifications\Ai\AiProviderCredentialInvalidNotification;
use App\Services\Notifications\NotificationDispatcher;

/**
 * Tells whoever relies on a workspace's own AI provider key that it has
 * stopped working: its owner for a personal key, the owners/admins (and
 * whoever added it) for a team key.
 */
class AiProviderCredentialAlerts
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly AiProviderKeyChecker $checker,
    ) {}

    public function stoppedWorking(AiProviderCredential $credential): void
    {
        $workspace = Workspace::query()->findOrFail($credential->workspace_id);
        $creator = $credential->created_by === null ? null : User::query()->find($credential->created_by);

        $recipients = $credential->scope === ConnectorCredentialScope::Personal
            ? collect([$creator])->filter()
            : $this->notifications->ownersAndAdmins($workspace)
                ->push($creator)
                ->filter()
                ->unique('id');

        $this->notifications->dispatch($recipients, new AiProviderCredentialInvalidNotification(
            $credential,
            $workspace,
            $this->checker->label($credential->execution_provider),
        ));
    }
}
