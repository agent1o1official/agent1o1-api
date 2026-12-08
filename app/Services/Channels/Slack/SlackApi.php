<?php

namespace App\Services\Channels\Slack;

use App\Contracts\Channels\SlackWorkspace;
use App\Services\Channels\ChannelText;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The Slack Web API calls agents need, with the install's bot token.
 * Every call throws `SlackApiException` on `ok: false` or a 429, so callers
 * can retry later (rate limit) or switch the install off (revoked).
 */
class SlackApi
{
    private const string BASE = 'https://slack.com/api/';

    /**
     * Slack's own limit is 40,000 characters; a little room for the cut mark.
     */
    public const int MAX_TEXT = 39_000;

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return string the posted message's `ts`
     */
    public function postMessage(SlackWorkspace $install, string $channel, ?string $threadTs, string $text, array $blocks = []): string
    {
        $response = $this->call($install, 'chat.postMessage', array_filter([
            'channel' => $channel,
            'thread_ts' => $threadTs,
            'text' => ChannelText::cap($text, self::MAX_TEXT),
            'blocks' => $blocks === [] ? null : $blocks,
            'unfurl_links' => false,
        ], fn (mixed $value): bool => $value !== null));

        return (string) $response->json('ts');
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    public function updateMessage(SlackWorkspace $install, string $channel, string $ts, string $text, array $blocks = []): void
    {
        $this->call($install, 'chat.update', [
            'channel' => $channel,
            'ts' => $ts,
            'text' => ChannelText::cap($text, self::MAX_TEXT),
            // An empty list clears blocks a placeholder may have had.
            'blocks' => $blocks,
        ]);
    }

    /**
     * Best effort: a message that's already gone is fine.
     */
    public function deleteMessage(SlackWorkspace $install, string $channel, string $ts): void
    {
        try {
            $this->call($install, 'chat.delete', ['channel' => $channel, 'ts' => $ts]);
        } catch (SlackApiException $e) {
            if ($e->isRateLimited() || $e->isRevoked()) {
                throw $e;
            }
        }
    }

    /**
     * Starts a message Slack shows as it is written (`chat.startStream`).
     * Outside a DM, Slack needs the person it is written for.
     *
     * @param  array{user_id: string, team_id: string}|null  $recipient
     * @return string the streaming message's `ts`
     */
    public function startStream(SlackWorkspace $install, string $channel, string $threadTs, string $markdown, ?array $recipient = null): string
    {
        $response = $this->call($install, 'chat.startStream', array_filter([
            'channel' => $channel,
            'thread_ts' => $threadTs,
            'markdown_text' => $markdown,
            'recipient_user_id' => $recipient['user_id'] ?? null,
            'recipient_team_id' => $recipient['team_id'] ?? null,
        ], fn (mixed $value): bool => $value !== null));

        return (string) $response->json('ts');
    }

    public function appendStream(SlackWorkspace $install, string $channel, string $ts, string $markdown): void
    {
        $this->call($install, 'chat.appendStream', ['channel' => $channel, 'ts' => $ts, 'markdown_text' => $markdown]);
    }

    /**
     * Ends the stream, adding `$markdown` and `$blocks` (buttons) last.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    public function stopStream(SlackWorkspace $install, string $channel, string $ts, string $markdown = '', array $blocks = []): void
    {
        $this->call($install, 'chat.stopStream', array_filter([
            'channel' => $channel,
            'ts' => $ts,
            'markdown_text' => $markdown === '' ? null : $markdown,
            'blocks' => $blocks === [] ? null : $blocks,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * A canvas with `$markdown` (`canvases:write`). Given a channel, the
     * channel's members can read it.
     *
     * @return string the canvas id
     */
    public function createCanvas(SlackWorkspace $install, string $title, string $markdown): string
    {
        $response = $this->call($install, 'canvases.create', [
            'title' => $title,
            'document_content' => ['type' => 'markdown', 'markdown' => $markdown],
        ]);

        return (string) $response->json('canvas_id');
    }

    /**
     * Lets a channel's members read a canvas. Slack refuses DM channels:
     * share with the person instead (`shareCanvasWithUser()`).
     */
    public function shareCanvasWithChannel(SlackWorkspace $install, string $canvasId, string $channel): void
    {
        $this->call($install, 'canvases.access.set', ['canvas_id' => $canvasId, 'access_level' => 'read', 'channel_ids' => [$channel]]);
    }

    public function shareCanvasWithUser(SlackWorkspace $install, string $canvasId, string $userId): void
    {
        $this->call($install, 'canvases.access.set', ['canvas_id' => $canvasId, 'access_level' => 'read', 'user_ids' => [$userId]]);
    }

    /**
     * A link to a canvas, or any file, from `files.info`.
     */
    public function filePermalink(SlackWorkspace $install, string $fileId): ?string
    {
        $response = $this->call($install, 'files.info', ['file' => $fileId], get: true);

        return $response->json('file.permalink');
    }

    /**
     * Previews for the links of a `link_shared` event (`links:write`).
     *
     * @param  array<string, array{blocks: list<array<string, mixed>>}>  $unfurls  by URL
     */
    public function unfurl(SlackWorkspace $install, string $channel, string $ts, array $unfurls): void
    {
        $this->call($install, 'chat.unfurl', ['channel' => $channel, 'ts' => $ts, 'unfurls' => $unfurls]);
    }

    /**
     * Ends a Workflow Builder step (`function_executed`) with its outputs,
     * using the token Slack gave for that execution.
     *
     * @param  array<string, mixed>  $outputs
     */
    public function completeFunction(string $executionToken, string $executionId, array $outputs): void
    {
        $this->callWithToken($executionToken, 'functions.completeSuccess', ['function_execution_id' => $executionId, 'outputs' => (object) $outputs]);
    }

    public function failFunction(string $executionToken, string $executionId, string $error): void
    {
        $this->callWithToken($executionToken, 'functions.completeError', ['function_execution_id' => $executionId, 'error' => $error]);
    }

    /**
     * Best effort: a reaction that fails (already added, missing scope)
     * changes nothing about the reply.
     */
    public function addReaction(SlackWorkspace $install, string $channel, string $ts, string $name): void
    {
        try {
            $this->call($install, 'reactions.add', ['channel' => $channel, 'timestamp' => $ts, 'name' => $name]);
        } catch (SlackApiException) {
            // Ignored on purpose.
        }
    }

    /**
     * The status under the app's name in an Agents panel thread, such as
     * "is thinking…". Slack clears it when the app posts in the thread;
     * an empty status clears it now.
     */
    public function setAssistantStatus(SlackWorkspace $install, string $channel, string $threadTs, string $status): void
    {
        $this->call($install, 'assistant.threads.setStatus', ['channel_id' => $channel, 'thread_ts' => $threadTs, 'status' => $status]);
    }

    /**
     * The prompts offered when someone opens a new Agents panel thread.
     * Slack shows at most four.
     *
     * @param  list<array{title: string, message: string}>  $prompts
     */
    public function setAssistantSuggestedPrompts(SlackWorkspace $install, string $channel, string $threadTs, array $prompts): void
    {
        $this->call($install, 'assistant.threads.setSuggestedPrompts', [
            'channel_id' => $channel,
            'thread_ts' => $threadTs,
            'prompts' => array_slice($prompts, 0, 4),
        ]);
    }

    /**
     * The thread's name in the Agents panel's history.
     */
    public function setAssistantTitle(SlackWorkspace $install, string $channel, string $threadTs, string $title): void
    {
        $this->call($install, 'assistant.threads.setTitle', ['channel_id' => $channel, 'thread_ts' => $threadTs, 'title' => $title]);
    }

    /**
     * @return array{email: string|null, name: string|null}|null null when Slack doesn't know the user
     */
    public function user(SlackWorkspace $install, string $userId): ?array
    {
        try {
            $response = $this->call($install, 'users.info', ['user' => $userId], get: true);
        } catch (SlackApiException $e) {
            if ($e->isRateLimited() || $e->isRevoked()) {
                throw $e;
            }

            return null;
        }

        return [
            'email' => $response->json('user.profile.email'),
            'name' => $response->json('user.profile.display_name') ?: $response->json('user.real_name') ?: $response->json('user.name'),
        ];
    }

    /**
     * The thread's messages before `$beforeTs`, oldest first, as
     * `[user, text]` pairs (`user` is a Slack user id, or null for a bot).
     *
     * @return list<array{user: string|null, text: string}>
     */
    public function threadMessages(SlackWorkspace $install, string $channel, string $threadTs, string $beforeTs, int $limit = 20): array
    {
        $response = $this->call($install, 'conversations.replies', [
            'channel' => $channel,
            'ts' => $threadTs,
            'latest' => $beforeTs,
            'inclusive' => false,
            'limit' => $limit,
        ], get: true);

        return collect($response->json('messages') ?? [])
            ->filter(fn (mixed $message): bool => is_array($message) && filled($message['text'] ?? null))
            ->take(-$limit)
            ->map(fn (array $message): array => ['user' => isset($message['bot_id']) ? null : ($message['user'] ?? null), 'text' => (string) $message['text']])
            ->values()
            ->all();
    }

    /**
     * Public and private channels the app can see, sorted by name. Capped,
     * so a huge Slack workspace can't stall the request.
     *
     * @return list<array{id: string, name: string, is_private: bool, is_member: bool}>
     */
    public function channels(SlackWorkspace $install, int $max = 1000): array
    {
        $channels = [];
        $cursor = null;

        do {
            $response = $this->call($install, 'conversations.list', array_filter([
                'types' => 'public_channel,private_channel',
                'exclude_archived' => true,
                'limit' => 200,
                'cursor' => $cursor,
            ], fn (mixed $value): bool => $value !== null), get: true);

            foreach ($response->json('channels') ?? [] as $channel) {
                $channels[] = [
                    'id' => (string) $channel['id'],
                    'name' => (string) ($channel['name'] ?? $channel['id']),
                    'is_private' => (bool) ($channel['is_private'] ?? false),
                    'is_member' => (bool) ($channel['is_member'] ?? false),
                ];
            }

            $cursor = $response->json('response_metadata.next_cursor') ?: null;
        } while ($cursor !== null && count($channels) < $max);

        usort($channels, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return array_slice($channels, 0, $max);
    }

    /**
     * Who a bot token belongs to: its Slack workspace and bot user.
     *
     * @return array{team_id: string, team: string|null, user_id: string|null}
     */
    public function whoAmI(string $botToken): array
    {
        $response = Http::withToken($botToken)->timeout(15)->asForm()->post(self::BASE.'auth.test');

        if ($response->json('ok') !== true) {
            throw new SlackApiException('auth.test', (string) ($response->json('error') ?? "http_{$response->status()}"));
        }

        return [
            'team_id' => (string) $response->json('team_id'),
            'team' => $response->json('team'),
            'user_id' => $response->json('user_id'),
        ];
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    /**
     * A file shared in Slack, from its `url_private_download`, with the bot
     * token (`files:read`). Only Slack's own file hosts are fetched, so a
     * crafted event can't send the token elsewhere.
     *
     * @throws SlackApiException
     */
    public function downloadFile(SlackWorkspace $install, string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! in_array($host, ['files.slack.com', 'slack-files.com'], true)) {
            throw new SlackApiException('files.download', 'invalid_url');
        }

        $response = Http::withToken($install->slackBotToken())->timeout(20)->withOptions(['allow_redirects' => false])->get($url);

        // Slack answers a token without `files:read` with its sign-in page.
        if (! $response->successful() || str_starts_with((string) $response->header('Content-Type'), 'text/html')) {
            throw new SlackApiException('files.download', $response->successful() ? 'missing_scope' : "http_{$response->status()}");
        }

        return $response->body();
    }

    private function call(SlackWorkspace $install, string $method, array $parameters, bool $get = false): Response
    {
        return $this->callWithToken($install->slackBotToken(), $method, $parameters, $get);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function callWithToken(string $token, string $method, array $parameters, bool $get = false): Response
    {
        $request = Http::withToken($token)->timeout(15);

        $response = $get
            ? $request->get(self::BASE.$method, $parameters)
            : $request->asJson()->post(self::BASE.$method, $parameters);

        if ($response->status() === 429) {
            throw new SlackApiException($method, 'ratelimited', max(1, (int) $response->header('Retry-After')));
        }

        if ($response->json('ok') !== true) {
            throw new SlackApiException($method, (string) ($response->json('error') ?? "http_{$response->status()}"));
        }

        return $response;
    }
}
