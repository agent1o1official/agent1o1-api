<?php

namespace App\Http\Controllers\Hosted;

use App\Exceptions\RunStateException;
use App\Exceptions\UsageBlockedException;
use App\Exceptions\WorkspaceSuspendedException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Services\Channels\Hosted\HostedChat;
use App\Services\Channels\Hosted\HostedChatLimitReached;
use App\Services\Channels\Hosted\HostedPages;
use App\Services\Channels\Hosted\TurnstileVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * An agent's public chat page, for anyone with the link: no account, no
 * API key. What a visitor may do is decided here:
 *
 * - The page must exist and be switched on, else 404.
 * - A password-protected page needs the token `unlock` hands out
 *   (`X-Page-Access`) for everything but reading its name.
 * - A conversation is reached only with the visitor token it was started
 *   with (`X-Visitor-Token`): visitors never see each other's chats.
 * - Starting a conversation passes Turnstile when it is configured; every
 *   route is rate-limited per address, and messages per page per day.
 */
class HostedAgentPageController extends Controller
{
    public function __construct(
        private readonly HostedPages $pages,
        private readonly HostedChat $chat,
    ) {}

    public function show(string $slug): JsonResponse
    {
        $page = $this->page($slug);
        $branding = $this->pages->showsBranding($page);

        return ApiResponse::success(['page' => [
            'slug' => $page->external_ref,
            'title' => $page->settings['title'] ?? $page->agent->name,
            'description' => $page->agent->description,
            'greeting' => $page->settings['greeting'] ?? null,
            'icon' => $page->agent->icon,
            'color' => $page->agent->color,
            'needs_password' => $this->pages->needsPassword($page),
            'branding' => ['show' => $branding, 'url' => $branding ? $this->pages->brandingUrl() : null],
            'max_message_chars' => (int) config('channels.hosted.max_message_chars'),
        ]]);
    }

    public function unlock(Request $request, string $slug): JsonResponse
    {
        $page = $this->page($slug);
        abort_unless($this->pages->needsPassword($page), 404);

        $validated = $request->validate(['password' => ['required', 'string', 'max:200']]);
        $token = $this->pages->unlock($page, $validated['password']);

        if ($token === null) {
            return ApiResponse::validationError(['password' => ["That password isn't right."]]);
        }

        return ApiResponse::success(['access_token' => $token]);
    }

    public function start(Request $request, string $slug, TurnstileVerifier $turnstile): JsonResponse
    {
        $page = $this->unlockedPage($request, $slug);

        $validated = $request->validate(['turnstile_token' => ['nullable', 'string', 'max:2048']]);

        if (! $turnstile->passes($validated['turnstile_token'] ?? null, $request->ip())) {
            return ApiResponse::error('Please complete the check before starting a chat.', 422);
        }

        $conversation = $this->chat->start($page, $this->visitorKey($request));

        return ApiResponse::created([
            'conversation_id' => $conversation->id,
            'visitor_token' => $this->pages->visitorToken($page, $conversation->id),
        ]);
    }

    public function transcript(Request $request, string $slug, string $conversation): JsonResponse
    {
        $page = $this->unlockedPage($request, $slug);

        return ApiResponse::success($this->chat->transcript($this->conversation($request, $page, $conversation)));
    }

    public function send(Request $request, string $slug, string $conversation): JsonResponse
    {
        $page = $this->unlockedPage($request, $slug);
        $chat = $this->conversation($request, $page, $conversation);

        $validated = $request->validate(['message' => ['required', 'string', 'max:'.(int) config('channels.hosted.max_message_chars')]]);

        try {
            $this->chat->send($page, $chat, trim($validated['message']));
        } catch (HostedChatLimitReached $e) {
            return ApiResponse::error($e->getMessage(), 429);
        } catch (RunStateException) {
            return ApiResponse::error('Still answering your last message. Send this once the reply is in.', 409);
        } catch (UsageBlockedException|WorkspaceSuspendedException) {
            return ApiResponse::error('This assistant can\'t answer right now. Please try again later.', 503);
        }

        return ApiResponse::success($this->chat->transcript($chat), 'Message sent.', 202);
    }

    private function page(string $slug): ChannelDeployment
    {
        $page = $this->pages->find($slug);
        abort_if($page === null || $page->agent === null, 404, 'This page doesn\'t exist or is switched off.');

        return $page;
    }

    private function unlockedPage(Request $request, string $slug): ChannelDeployment
    {
        $page = $this->page($slug);
        abort_unless($this->pages->isUnlocked($page, $request->header(HostedPages::ACCESS_HEADER)), 403, 'Enter the password to use this page.');

        return $page;
    }

    private function conversation(Request $request, ChannelDeployment $page, string $id): ChannelConversation
    {
        abort_unless($this->pages->conversationIdFor($page, $request->header(HostedPages::VISITOR_HEADER)) === $id, 404);

        return ChannelConversation::query()->where('deployment_id', $page->id)->with('session')->findOrFail($id);
    }

    /**
     * Who the visitor is, without keeping their address: a keyed hash.
     */
    private function visitorKey(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }
}
