<?php

namespace App\Mail\Agents;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\RfcComplianceException;

/**
 * An agent's reply to an email, sent from the agent's own address and
 * threaded under the message it answers. Plain text, as the agent wrote it.
 */
class AgentEmailReply extends Mailable
{
    use Queueable;

    /**
     * @param  string|null  $messageId  this reply's own Message-ID, without brackets
     */
    public function __construct(
        public string $fromAddress,
        public string $fromName,
        public string $originalSubject,
        public string $body,
        public ?string $footer,
        public ?string $inReplyTo,
        public ?string $references,
        public ?string $messageId = null,
    ) {}

    /**
     * `In-Reply-To` is the id the sender wrote, and not every sender writes
     * a valid one: an id header refuses those, so they go as plain text
     * rather than losing the whole reply.
     */
    public function envelope(): Envelope
    {
        $subject = $this->originalSubject === '' ? $this->fromName : $this->originalSubject;

        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            subject: Str::startsWith(Str::lower($subject), 're:') ? $subject : "Re: {$subject}",
            using: [function (Email $message): void {
                if (blank($this->inReplyTo)) {
                    return;
                }

                $id = trim($this->inReplyTo, '<> ');

                try {
                    $message->getHeaders()->addIdHeader('In-Reply-To', $id);
                } catch (RfcComplianceException) {
                    $message->getHeaders()->addTextHeader('In-Reply-To', "<{$id}>");
                }
            }],
        );
    }

    public function headers(): Headers
    {
        $references = array_values(array_filter(preg_split('/\s+/', (string) $this->references) ?: []));

        return new Headers(
            messageId: $this->messageId,
            references: array_map(fn (string $id): string => trim($id, '<>'), $references),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.agents.reply-text', with: ['body' => $this->body, 'footer' => $this->footer, 'name' => $this->fromName]);
    }
}
