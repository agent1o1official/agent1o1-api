<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleTelegramUpdateJob;
use App\Models\Channels\TelegramBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * An agent's Telegram bot's webhook, addressed by the bot's id. Telegram
 * sends back the secret it was given (`X-Telegram-Bot-Api-Secret-Token`),
 * which proves the update is from Telegram for this bot. Each update is
 * queued; Telegram retries an update it doesn't get a 200 for.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBot $bot): JsonResponse
    {
        $secret = (string) $bot->webhook_secret;

        abort_unless($bot->isConnected() && $secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 401);

        HandleTelegramUpdateJob::dispatch($bot->id, $request->json()->all());

        return response()->json(['ok' => true]);
    }
}
