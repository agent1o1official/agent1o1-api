<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleAgentEmailJob;
use App\Services\Assistant\Channels\EmailChannel;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Email\InboundEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Inbound email, posted by the mail provider. The secret token in the URL
 * proves it came from the provider. Mail to an agent's address is queued
 * for the agents (`HandleAgentEmailJob`); mail to the assistant's address
 * is the assistant's. One email can reach both.
 */
class AssistantEmailWebhookController extends Controller
{
    public function __invoke(Request $request, EmailChannel $email, AgentEmailAddresses $agentAddresses): JsonResponse
    {
        $secret = (string) config('assistant.channels.email.inbound_token');

        $token = $request->query('token');

        abort_if($secret === '' || ! is_string($token) || ! hash_equals($secret, $token), 404);

        $payload = $request->json()->all();

        $forAgents = collect(InboundEmail::fromPostmark($payload)->recipients)
            ->contains(fn (string $address): bool => $agentAddresses->localPartOf($address) !== null);

        if ($forAgents) {
            HandleAgentEmailJob::dispatch($payload);
        }

        $assistant = $email->handle($payload);

        return response()->json(['result' => $forAgents ? "agents: queued; assistant: {$assistant}" : $assistant]);
    }
}
