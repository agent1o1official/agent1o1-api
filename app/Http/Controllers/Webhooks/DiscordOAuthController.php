<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Channels\DiscordGuild;
use App\Services\Channels\Discord\DiscordApi;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Where Discord sends an admin back after "Add to Discord": the code is
 * exchanged for the server the app was added to, which is linked to the
 * workspace named in the signed `state`. A server already linked to another
 * workspace stays with it.
 */
class DiscordOAuthController extends Controller
{
    public function __invoke(Request $request, DiscordApi $discord): RedirectResponse
    {
        try {
            $state = Crypt::decrypt((string) $request->query('state'));
        } catch (DecryptException) {
            abort(400, 'Invalid install link.');
        }

        abort_if(! is_array($state) || ($state['expires'] ?? 0) < time(), 400, 'This install link has expired. Start again from the app.');

        $back = config('app.frontend_url').(str_starts_with((string) ($state['return_to'] ?? ''), '/') && ! str_starts_with((string) $state['return_to'], '//') ? $state['return_to'] : "/{$state['workspace_id']}/agents");
        $outcome = fn (string $result): RedirectResponse => redirect()->away($back.(str_contains($back, '?') ? '&' : '?')."discord={$result}");

        if ($request->filled('error') || ! $request->filled('code')) {
            return $outcome('cancelled');
        }

        $guild = $discord->guildFromInstallCode((string) $request->query('code'), route('hooks.channels.discord.oauth'));

        if ($guild === null) {
            return $outcome('failed');
        }

        $existing = DiscordGuild::query()->where('guild_id', $guild['id'])->first();

        if ($existing !== null && $existing->workspace_id !== $state['workspace_id']) {
            return $outcome('taken');
        }

        DiscordGuild::query()->updateOrCreate(
            ['guild_id' => $guild['id']],
            ['workspace_id' => $state['workspace_id'], 'name' => $guild['name'], 'installed_by' => $state['user_id']],
        );

        return $outcome('connected');
    }
}
