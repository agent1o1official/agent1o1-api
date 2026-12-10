<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\ChannelDeployment;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Email\InboundEmail;
use App\Services\Channels\InboundMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * An email to one or more agents' addresses. Each agent it was sent to gets
 * it as a message in its own conversation for the thread (the thread key
 * includes the address), so CC'ing two agents gets two answers.
 *
 * Mail that fails SPF and DKIM is dropped: the sender's address is what
 * matches them to a member, so it has to be real.
 */
class HandleAgentEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $payload  the provider's inbound JSON
     */
    public function __construct(public array $payload)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(AgentEmailAddresses $addresses, ChannelInbox $inbox): void
    {
        $email = InboundEmail::fromPostmark($this->payload);

        if (config('assistant.channels.email.require_authentication') && ! $email->isAuthenticated()) {
            Log::info('Agent email dropped: sender failed SPF and DKIM.', ['from' => $email->from]);

            return;
        }

        if ($email->from === '' || ($email->text === '' && $email->subject === '')) {
            return;
        }

        foreach ($this->deploymentsFor($email, $addresses) as $deployment) {
            $inbox->receive($this->message($email, $deployment, $addresses));
        }
    }

    /**
     * @return list<ChannelDeployment>
     */
    private function deploymentsFor(InboundEmail $email, AgentEmailAddresses $addresses): array
    {
        $localParts = array_values(array_filter(array_map(fn (string $address): ?string => $addresses->localPartOf($address), $email->recipients)));

        if ($localParts === []) {
            return [];
        }

        return ChannelDeployment::query()
            ->where('channel', Channel::Email)
            ->whereIn('external_ref', $localParts)
            ->live()
            ->with(['agent', 'connection'])
            ->get()
            ->all();
    }

    private function message(InboundEmail $email, ChannelDeployment $deployment, AgentEmailAddresses $addresses): InboundMessage
    {
        $address = $addresses->address($deployment->external_ref);
        $body = Str::limit(($email->startsThread() && $email->subject !== '' ? "Subject: {$email->subject}\n\n" : '').$email->text, (int) config('channels.email.max_body_chars'));

        return new InboundMessage(
            channel: Channel::Email,
            connection: $deployment->connection,
            eventId: hash('sha256', $email->messageId.'|'.$address),
            externalUserId: $email->from,
            place: $deployment->external_ref,
            threadKey: $deployment->external_ref.':'.hash('sha256', $email->threadRoot()),
            messageRef: $email->messageId,
            text: $body,
            context: [
                'reply_to' => $email->from,
                'subject' => $email->subject,
                'in_reply_to' => $email->messageId,
                'references' => $email->referencesForReply(),
                'from_address' => $address,
                'from_name' => $deployment->agent->name,
            ],
            isDirect: false,
            startsThread: $email->startsThread(),
            files: $email->attachments,
        );
    }
}
