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
     * @param  array<string, string>  $receivedHeaders  the first (topmost) of each header: the ones the receiving server added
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
        public array $receivedHeaders = [],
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

        $receivedHeaders = Collection::make($payload['Headers'] ?? [])
            ->filter(fn (mixed $header): bool => is_array($header))
            ->reverse()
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
            receivedHeaders: $receivedHeaders,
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
     * Whether the From address is proven: by the results the receiving
     * server added on top (never a header further down, which the sender
     * could have written), a DMARC pass, or a DKIM or SPF pass for the From
     * domain itself (or a parent or subdomain of it). A pass for some other
     * domain proves nothing about From. `Authentication-Results` only
     * counts from the server named in `channels.email.authserv_id`: without
     * it nothing says the receiving server wrote the topmost one, so only
     * its `Received-SPF` is trusted.
     */
    public function isAuthenticated(): bool
    {
        $domain = Str::lower(Str::after($this->from, '@'));

        if ($domain === '' || $domain === $this->from) {
            return false;
        }

        $results = $this->receivedHeaders['authentication-results'] ?? null;
        $trustedId = config('channels.email.authserv_id');

        if ($results !== null && filled($trustedId) && Str::lower(trim(Str::before($results, ';'))) === Str::lower(trim((string) $trustedId))) {
            $results = Str::lower($results);

            if (preg_match('/\bdmarc=pass\b/', $results) === 1) {
                return true;
            }

            if (preg_match_all('/\bdkim=pass\b[^;]*?\bheader\.(?:d|i)=@?([a-z0-9.-]+)/', $results, $dkim) > 0
                && collect($dkim[1])->contains(fn (string $signer): bool => self::aligned($signer, $domain))) {
                return true;
            }

            if (preg_match('/\bspf=pass\b[^;]*?\bsmtp\.mailfrom=(?:[^@\s;]*@)?([a-z0-9.-]+)/', $results, $spf) === 1 && self::aligned($spf[1], $domain)) {
                return true;
            }
        }

        $receivedSpf = Str::lower($this->receivedHeaders['received-spf'] ?? '');

        return Str::startsWith($receivedSpf, 'pass')
            && preg_match('/envelope-from=["<]?(?:[^@\s;"]*@)?([a-z0-9.-]+)/', $receivedSpf, $envelope) === 1
            && self::aligned($envelope[1], $domain);
    }

    /**
     * Relaxed alignment: the authenticated domain and the From domain are the
     * same, or one is a subdomain of the other.
     */
    private static function aligned(string $authenticated, string $from): bool
    {
        $authenticated = rtrim(Str::lower($authenticated), '.');

        if (! str_contains($authenticated, '.')) {
            return false;
        }

        return $authenticated === $from || Str::endsWith($from, '.'.$authenticated) || Str::endsWith($authenticated, '.'.$from);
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
