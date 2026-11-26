<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleWhatsAppMessageJob;
use App\Models\Channels\WhatsAppNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * An agent's WhatsApp number's webhook (Meta's Cloud API), addressed by
 * the number's id here:
 *
 * - `GET`: Meta checks the URL with the verify token shown in the app, and
 *   gets its challenge back.
 * - `POST`: messages, signed with the Meta app's secret
 *   (`X-Hub-Signature-256`). Each incoming message is queued; delivery
 *   statuses are ignored.
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request, WhatsAppNumber $number): Response
    {
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        abort_unless(
            $request->query('hub_mode') === 'subscribe' && is_string($token) && is_string($challenge) && hash_equals($number->verify_token, $token),
            403,
        );

        return response($challenge, 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request, WhatsAppNumber $number): JsonResponse
    {
        $secret = (string) $number->app_secret;
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless($number->isConnected() && $secret !== '' && hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 401);

        foreach ((array) $request->json('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                if (($value['metadata']['phone_number_id'] ?? null) !== $number->phone_number_id) {
                    continue;
                }

                $names = collect($value['contacts'] ?? [])->mapWithKeys(fn (array $contact): array => [(string) ($contact['wa_id'] ?? '') => $contact['profile']['name'] ?? null]);

                foreach ((array) ($value['messages'] ?? []) as $message) {
                    HandleWhatsAppMessageJob::dispatch($number->id, $message, $names[(string) ($message['from'] ?? '')] ?? null);
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
