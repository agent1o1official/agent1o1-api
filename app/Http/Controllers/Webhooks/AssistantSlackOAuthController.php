<?php

namespace App\Http\Controllers\Webhooks;

use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Integrations\Slack\SlackClient;
use App\Http\Controllers\Controller;
use App\Models\Assistant\AssistantSlackInstall;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

/**
 * Where Slack sends an admin back after "Add to Slack": the code becomes
 * the app's bot token for that Slack workspace, linked to the agent1o1
 * workspace named in the signed `state`. The admin lands back where they
 * started (`return_to`, a path in the app; the assistant page by default)
 * with `?slack=connected|cancelled|failed|taken`. A Slack workspace
 * another agent1o1 workspace already connected stays theirs (`taken`).
 */
class AssistantSlackOAuthController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        try {
            $state = Crypt::decrypt((string) $request->query('state'));
        } catch (DecryptException) {
            abort(400, 'Invalid install link.');
        }

        abort_if(! is_array($state) || ($state['expires'] ?? 0) < time(), 400, 'This install link has expired. Start again from the app.');

        $back = config('app.frontend_url').$this->returnPath($state);

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->away($this->withOutcome($back, 'cancelled'));
        }

        $response = SlackClient::withToken('')->withBodyFormat(BodyFormat::Form)->send('POST', '/oauth.v2.access', body: [
            'client_id' => config('assistant.channels.slack.client_id'),
            'client_secret' => config('assistant.channels.slack.client_secret'),
            'code' => $request->query('code'),
            'redirect_uri' => route('hooks.assistant.slack.oauth'),
        ]);

        if ($response->json('ok') !== true) {
            report(new RuntimeException('Slack install failed: '.($response->json('error') ?? $response->body())));

            return redirect()->away($this->withOutcome($back, 'failed'));
        }

        $teamId = (string) $response->json('team.id');

        $existing = AssistantSlackInstall::query()->where('slack_team_id', $teamId)->first();

        if ($existing !== null && $existing->workspace_id !== $state['workspace_id']) {
            return redirect()->away($this->withOutcome($back, 'taken'));
        }

        AssistantSlackInstall::query()->updateOrCreate(
            ['slack_team_id' => $teamId],
            [
                'team_name' => $response->json('team.name'),
                'bot_token' => (string) $response->json('access_token'),
                'bot_user_id' => $response->json('bot_user_id'),
                'workspace_id' => $state['workspace_id'],
                'installed_by' => $state['user_id'],
                'scopes' => $response->json('scope'),
            ],
        );

        return redirect()->away($this->withOutcome($back, 'connected'));
    }

    /**
     * Only a path inside the app: `return_to` is ours (the state is
     * encrypted), but a redirect never leaves the frontend's origin.
     *
     * @param  array<string, mixed>  $state
     */
    private function returnPath(array $state): string
    {
        $path = (string) ($state['return_to'] ?? '');

        if ($path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return "/{$state['workspace_id']}/assistant";
        }

        return $path;
    }

    private function withOutcome(string $url, string $outcome): string
    {
        return $url.(str_contains($url, '?') ? '&' : '?')."slack={$outcome}";
    }
}
