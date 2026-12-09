<?php

namespace App\Services\Channels\Slack;

use Agent1o1\Toolbox\Runs\RunStatus;
use App\Contracts\Channels\SlackWorkspace;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\Workflows\Workflow;
use Illuminate\Support\Str;

/**
 * Previews for links to the app pasted in Slack (`link_shared`): an
 * agent, a workflow or a run shows as a card with its name, status and an
 * "Open in Agent1o1" button.
 *
 * Only links into the agent1o1 workspace the Slack app is linked to are
 * previewed, and a card says no more than a name, a description and a
 * status: anyone in the Slack channel sees it. Anything else, or a link
 * to something that no longer exists, keeps Slack's plain link.
 */
class SlackLinkPreviews
{
    private const string AGENT_PATH = '#^/(?<workspace>[0-9a-f-]{36})/agents/(?<id>[0-9a-f-]{36})(?:/(?:edit|insights))?/?$#i';

    private const string WORKFLOW_PATH = '#^/(?<workspace>[0-9a-f-]{36})/playbooks/(?<id>[0-9a-f-]{36})(?:/edit)?/?$#i';

    private const string TRAIL_PATH = '#^/(?<workspace>[0-9a-f-]{36})/trail/?$#i';

    private const int DESCRIPTION_CHARS = 200;

    public function __construct(private readonly SlackApi $slack) {}

    /**
     * The app's own host, as Slack's manifest wants it (`unfurl_domains`).
     */
    public static function domain(): ?string
    {
        $host = parse_url((string) config('app.frontend_url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : null;
    }

    /**
     * Previews the event's links that point into the app.
     *
     * @param  array<string, mixed>  $event  Slack's `link_shared` event
     */
    public function handle(SlackWorkspace $install, array $event): void
    {
        $unfurls = [];

        foreach ((array) ($event['links'] ?? []) as $link) {
            $url = is_array($link) ? (string) ($link['url'] ?? '') : '';
            $blocks = $url === '' ? null : $this->preview($install->workspaceKey(), $url);

            if ($blocks !== null) {
                $unfurls[$url] = ['blocks' => $blocks];
            }
        }

        if ($unfurls === [] || ! isset($event['channel'], $event['message_ts'])) {
            return;
        }

        try {
            $this->slack->unfurl($install, (string) $event['channel'], (string) $event['message_ts'], $unfurls);
        } catch (SlackApiException $e) {
            if ($e->isRateLimited()) {
                throw $e;
            }

            report($e);
        }
    }

    /**
     * The card for one link, or null when it isn't one of ours.
     *
     * @return list<array<string, mixed>>|null
     */
    public function preview(string $workspaceId, string $url): ?array
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['host'] ?? null) !== self::domain()) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '/');
        parse_str((string) ($parts['query'] ?? ''), $query);

        return match (true) {
            preg_match(self::AGENT_PATH, $path, $match) === 1 => $this->forAgent($workspaceId, $match, $url),
            preg_match(self::WORKFLOW_PATH, $path, $match) === 1 => $this->forWorkflow($workspaceId, $match, $url),
            preg_match(self::TRAIL_PATH, $path, $match) === 1 && is_string($query['run'] ?? null) => $this->forRun($workspaceId, $match['workspace'], $query['run'], $url),
            default => null,
        };
    }

    /**
     * @param  array<int|string, string>  $match
     * @return list<array<string, mixed>>|null
     */
    private function forAgent(string $workspaceId, array $match, string $url): ?array
    {
        $agent = $match['workspace'] === $workspaceId
            ? Agent::query()->where('workspace_id', $workspaceId)->find($match['id'])
            : null;

        if ($agent === null) {
            return null;
        }

        return $this->card($url, ':robot_face:', $agent->name, 'Agent', $agent->description);
    }

    /**
     * @param  array<int|string, string>  $match
     * @return list<array<string, mixed>>|null
     */
    private function forWorkflow(string $workspaceId, array $match, string $url): ?array
    {
        $workflow = $match['workspace'] === $workspaceId
            ? Workflow::query()->where('workspace_id', $workspaceId)->find($match['id'])
            : null;

        if ($workflow === null) {
            return null;
        }

        $lastRun = $workflow->runs()->whereNull('parent_run_id')->latest('created_at')->first();
        $status = $workflow->isPublished() ? 'Published' : 'Draft';

        if ($lastRun !== null) {
            $status .= ' · last run '.$this->statusLabel($lastRun->status).' '.$lastRun->created_at->diffForHumans();
        }

        return $this->card($url, ':zap:', $workflow->name, "Workflow · {$status}", $workflow->description);
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function forRun(string $workspaceId, string $linkWorkspace, string $runId, string $url): ?array
    {
        $run = $linkWorkspace === $workspaceId && Str::isUuid($runId)
            ? Run::query()->where('workspace_id', $workspaceId)->find($runId)
            : null;

        if ($run === null) {
            return null;
        }

        $runnable = $run->runnable;
        $name = match (true) {
            $runnable instanceof Workflow => $runnable->name,
            $runnable instanceof AgentSession => $runnable->agent->name ?? 'Agent',
            default => 'Run',
        };

        // No error text: it can carry details the channel shouldn't see.
        $status = 'Run · '.$this->statusLabel($run->status).' · started '.($run->started_at ?? $run->created_at)->diffForHumans();

        return $this->card($url, $this->statusEmoji($run->status), $name, $status, null);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function card(string $url, string $emoji, string $title, string $kind, ?string $description): array
    {
        $text = "{$emoji} *<{$url}|".SlackMarkdown::escape($title).'>*';

        if (filled($description)) {
            $text .= "\n".SlackMarkdown::escape(Str::limit(trim((string) $description), self::DESCRIPTION_CHARS));
        }

        return [
            [
                'type' => 'section',
                'text' => ['type' => 'mrkdwn', 'text' => $text],
                'accessory' => [
                    'type' => 'button',
                    'text' => ['type' => 'plain_text', 'text' => 'Open in Agent1o1'],
                    'url' => $url,
                    'action_id' => 'open_link',
                ],
            ],
            ['type' => 'context', 'elements' => [['type' => 'mrkdwn', 'text' => SlackMarkdown::escape($kind)]]],
        ];
    }

    private function statusLabel(RunStatus $status): string
    {
        return match ($status) {
            RunStatus::AwaitingApproval => 'waiting for approval',
            RunStatus::AwaitingCallback => 'waiting',
            default => $status->value,
        };
    }

    private function statusEmoji(RunStatus $status): string
    {
        return match ($status) {
            RunStatus::Completed => ':white_check_mark:',
            RunStatus::Failed => ':x:',
            RunStatus::Cancelled => ':no_entry_sign:',
            RunStatus::AwaitingApproval, RunStatus::AwaitingCallback => ':hourglass_flowing_sand:',
            default => ':arrows_counterclockwise:',
        };
    }
}
