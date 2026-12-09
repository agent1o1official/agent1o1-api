<?php

namespace Agent1o1\Toolbox\Http\Errors;

use Closure;
use Illuminate\Http\Client\Response;

/**
 * How a client words an error the API returned: where the API's own message
 * is, the sentence around it, and a hint per status code.
 */
final class ErrorFormat
{
    /**
     * @var array<int, string>
     */
    private array $hints = [];

    /**
     * @param  Closure(string $name, string $message, string $hint, Response $response, string $path): string  $sentence
     * @param  list<string>  $messagePaths
     * @param  (Closure(Response): ?string)|null  $messageReader
     */
    private function __construct(
        private readonly Closure $sentence,
        private readonly array $messagePaths,
        private readonly ?Closure $messageReader = null,
    ) {}

    /**
     * "{Name} error: {message}." followed by the status hint, if any. The
     * period is left out when the message already ends with one.
     */
    public static function named(string ...$messagePaths): self
    {
        return new self(
            fn (string $name, string $message, string $hint): string => "{$name} error: {$message}".(str_ends_with($message, '.') ? '' : '.').($hint === '' ? '' : " {$hint}"),
            array_values($messagePaths),
        );
    }

    /**
     * "{Name} API error [{path}]: {message}", the message being the first
     * found at the paths, else the whole body.
     */
    public static function endpoint(string ...$messagePaths): self
    {
        $format = new self(
            fn (string $name, string $message, string $hint, Response $response, string $path): string => "{$name} API error [{$path}]: {$message}",
            array_values($messagePaths),
        );

        return $format->readMessageUsing(fn (Response $response): string => $format->messageAtPaths($response) ?? $response->body());
    }

    /**
     * A sentence of the client's own. `$path` is the path or URL that was
     * asked for, as the caller gave it.
     *
     * @param  Closure(string $name, string $message, string $hint, Response $response, string $path): string  $sentence
     */
    public static function custom(Closure $sentence, string ...$messagePaths): self
    {
        return new self($sentence, array_values($messagePaths));
    }

    /**
     * Reads the API's message with a closure instead of from paths, for APIs
     * that spread it over several fields.
     *
     * @param  Closure(Response): ?string  $reader
     */
    public function readMessageUsing(Closure $reader): self
    {
        $format = new self($this->sentence, $this->messagePaths, $reader);
        $format->hints = $this->hints;

        return $format;
    }

    public function hint(int $status, string $hint): self
    {
        $format = clone $this;
        $format->hints[$status] = $hint;

        return $format;
    }

    public function describe(string $name, Response $response, string $path = ''): string
    {
        return ($this->sentence)($name, $this->message($response), $this->hints[$response->status()] ?? '', $response, $path);
    }

    /**
     * The API's own message, or "HTTP {status}" when it gave none.
     */
    public function message(Response $response): string
    {
        $message = $this->messageReader !== null ? ($this->messageReader)($response) : $this->messageAtPaths($response);

        return $message !== null && $message !== '' ? $message : "HTTP {$response->status()}";
    }

    private function messageAtPaths(Response $response): ?string
    {
        foreach ($this->messagePaths as $path) {
            $value = $response->json($path);

            if (is_scalar($value) && (string) $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }
}
