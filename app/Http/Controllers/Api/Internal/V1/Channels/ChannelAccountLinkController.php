<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use App\Authorization\WorkspaceContext;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelAdapters;
use App\Services\Channels\ChannelIdentities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Confirms a link from a channel (see `ChannelAccountLinks`): ties the
 * channel account it names to the signed-in person, who must be a member of
 * the workspace the channel is connected to.
 */
class ChannelAccountLinkController extends Controller
{
    public function show(Request $request, ChannelAccountLinks $links): JsonResponse
    {
        $link = $links->open((string) $request->query('token'));

        abort_if($link === null, 404, 'This link has expired. Ask for a new one where you got it.');

        return ApiResponse::success([
            'channel' => $link['channel']->value,
            'channel_label' => $link['channel']->label(),
            'display_name' => $link['display_name'],
            'external_user_id' => $link['external_user_id'],
            'workspace_name' => Workspace::query()->whereKey($link['connection']->workspaceKey())->value('name'),
        ]);
    }

    public function store(Request $request, ChannelAccountLinks $links, ChannelIdentities $identities, ChannelAdapters $adapters): JsonResponse
    {
        $validated = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        $link = $links->open($validated['token']);

        abort_if($link === null, 404, 'This link has expired. Ask for a new one where you got it.');

        $workspace = Workspace::query()->findOrFail($link['connection']->workspaceKey());
        $user = $request->user();

        abort_if(WorkspaceContext::resolveRole($workspace, $user) === null, 403, "You're not a member of {$workspace->name}. Ask an admin to invite you first.");

        abort_unless($links->claim($validated['token']), 404, 'This link was already used. Ask for a new one where you got it.');

        $identity = $identities->link($link['connection'], $link['external_user_id'], $user, $adapters->for($link['channel']), $link['display_name']);

        if ($identity === null) {
            $links->release($validated['token']);
        }

        abort_if($identity === null, 409, "That {$link['channel']->label()} account is already linked to another member of {$workspace->name}.");

        return ApiResponse::success([
            'channel_label' => $link['channel']->label(),
            'workspace_name' => $workspace->name,
        ], 'Account linked.');
    }
}
