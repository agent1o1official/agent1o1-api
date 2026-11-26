<?php

namespace App\Services\Channels\Email;

use App\Services\Assistant\Inbox\MailAddress;
use App\Services\Channels\ChannelFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * An inbound email as the mail provider posts it (Postmark's JSON), read
 * the way the assistant and agents both need: who sent it, to whom, which
 * thread it belongs to, its reply text, and whether the sender passed SPF
 * or DKIM.
 */
final readonly class InboundEmail
{
    /**
     * @param  array<string, string>  $headers  lower-cased names
     * @param  list<string>  $recipients  lower-cased To and Cc addresses
     * @param  list<ChannelFile>  $attachments  with their content inline
     */
    public function __construct(
        public string $from,
        public ?string $fromName,
        public array $recipients,
        public string $subject,
        public string $text,
        public array $headers,
        public string $messageId,
        public array $attachments = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPostmark(array $payload): self
    {
        $headers = Collection::make($payload['Headers'] ?? [])
            ->filter(fn (mixed $header): bool => is_array($header))
            ->mapWithKeys(fn (array $header): array => [Str::lower((string) ($header['Name'] ?? '')) => (string) ($header['Value'] ?? '')])
            ->all();

        $recipients = Collection::make([...($payload['ToFull'] ?? []), ...($payload['CcFull'] ?? [])])
            ->pluck('Email')
            ->filter(fn (mixed $address): bool => is_string($address) && $address !== '')
            ->map(fn (string $address): string => Str::lower(trim($address)))
            ->unique()
            ->values()
            ->all();

        $messageId = (string) ($payload['MessageID'] ?? '');

        return new self(
            from: Str::lower(trim((string) ($payload['FromFull']['Email'] ?? MailAddress::bare((string) ($payload['From'] ?? ''))))),
            fromName: filled($payload['FromFull']['Name'] ?? null) ? (string) $payload['FromFull']['Name'] : null,
            recipients: $recipients,
            subject: trim((string) ($payload['Subject'] ?? '')),
            text: trim((string) ($payload['StrippedTextReply'] ?? '')) ?: trim((string) ($payload['TextBody'] ?? '')),
            headers: $headers,
            messageId: $headers['message-id'] ?? '<'.($messageId !== '' ? $messageId : (string) Str::uuid()).'>',
            attachments: self::attachments($payload),
        );
    }

    /**
     * Attached files, leaving out images shown inline in the body (logos in
     * a signature, mostly).
     *
     * @param  array<string, mixed>  $payload
     * @return list<ChannelFile>
     */
    private static function attachments(array $payload): array
    {
        return Collection::make($payload['Attachments'] ?? [])
            ->filter(fn (mixed $file): bool => is_array($file) && is_string($file['Content'] ?? null) && blank($file['ContentID'] ?? null))
            ->values()
            ->map(fn (array $file, int $index): ChannelFile => new ChannelFile(
                "email:{$index}",
                (string) ($file['Name'] ?? 'attachment'),
                $file['ContentType'] ?? null,
                isset($file['ContentLength']) ? (int) $file['ContentLength'] : null,
                (string) base64_decode($file['Content'], true),
            ))
            ->all();
    }

    /**
     * Either check passing is enough: SPF proves the sending server, DKIM the
     * signing domain.
     */
    public function isAuthenticated(): bool
    {
        $results = Str::lower(($this->headers['authentication-results'] ?? '').' '.($this->headers['received-spf'] ?? ''));

        return Str::contains($results, ['dkim=pass', 'spf=pass']) || Str::startsWith(Str::lower($this->headers['received-spf'] ?? ''), 'pass');
    }

    /**
     * The first message of the thread, so every reply lands in one
     * conversation: the first `References` id, else `In-Reply-To`, else this
     * message itself.
     */
    public function threadRoot(): string
    {
        $references = preg_split('/\s+/', trim($this->headers['references'] ?? '')) ?: [];

        return collect($references)->filter()->first() ?? ($this->headers['in-reply-to'] ?? null) ?: $this->messageId;
    }

    public function startsThread(): bool
    {
        return $this->threadRoot() === $this->messageId;
    }

    /**
     * The `References` to send with a reply: the thread so far, then this
     * message.
     */
    public function referencesForReply(): string
    {
        return trim(($this->headers['references'] ?? '').' '.$this->messageId);
    }

    /**
     * The subject without its `Re:`/`Fwd:` prefixes.
     */
    public function topic(): string
    {
        return trim((string) preg_replace('/^((re|fwd?|aw|sv):\s*)+/i', '', $this->subject));
    }
}
