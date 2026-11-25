<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Hosted\HostedPages;
use Illuminate\Http\JsonResponse;

/**
 * What the email and hosted-page channels look like on this server, for
 * their setup panels: whether inbound mail is set up and on which domain,
 * and where pages live and how much they may answer.
 */
class ChannelOptionsController extends Controller
{
    public function __invoke(Workspace $workspace, AgentEmailAddresses $addresses, HostedPages $pages): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        return ApiResponse::success([
            'email' => [
                'available' => filled(config('assistant.channels.email.inbound_token')),
                'domain' => $addresses->domain(),
            ],
            'hosted' => [
                'base_url' => rtrim($pages->url(''), '/').'/',
                'daily_message_limit' => (int) config('channels.hosted.daily_message_limit'),
            ],
        ]);
    }
}
