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

    public function envelope(): Envelope
    {
        $subject = $this->originalSubject === '' ? $this->fromName : $this->originalSubject;

        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            subject: Str::startsWith(Str::lower($subject), 're:') ? $subject : "Re: {$subject}",
            using: [function (Email $message): void {
                if (filled($this->inReplyTo)) {
                    $message->getHeaders()->addIdHeader('In-Reply-To', trim($this->inReplyTo, '<>'));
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
