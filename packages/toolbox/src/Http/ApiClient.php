<?php

namespace Agent1o1\Toolbox\Http;

use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Agent1o1\Toolbox\Http\Events\ApiCallFinished;
use Agent1o1\Toolbox\Http\Exceptions\ApiRateLimited;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Http\Exceptions\ResponseTooLarge;
use Agent1o1\Toolbox\Http\Pagination\NextPage;
use Agent1o1\Toolbox\Http\Pagination\Pagination;
use Agent1o1\Toolbox\Http\Retries\RetryPolicy;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\LazyCollection;
use LogicException;
use Psr\Http\Message\StreamInterface;

/**
 * One external API: where it is, how to log in, how it words errors and how
 * it pages lists. Extend it once per provider and override the hooks that
 * differ from the defaults; every request goes through Laravel's HTTP
 * client, so `Http::fake()` works as usual.
 */
abstract class ApiClient
{
    private ?int $timeoutOverride = null;

    private ?BodyFormat $bodyFormatOverride = null;

    private bool $followsRedirects = true;

    private ?RetryPolicy $retryPolicyOverride = null;

    final public function __construct(protected readonly ApiCredentials $credentials) {}

    public static function for(ApiCredentials $credentials): static
    {
        return new static($credentials);
    }

    /**
     * @param  array<string, mixed>  $data  other stored fields the API needs
     */
    public static function withToken(string $token, array $data = []): static
    {
        return new static(new ApiCredentials($token, $data));
    }

    /**
     * A copy that gives up after `$seconds` instead of the client's usual timeout.
     */
    public function withTimeout(int $seconds): static
    {
        $client = clone $this;
        $client->timeoutOverride = $seconds;

        return $client;
    }

    /**
     * A copy that retries by `$policy` instead of the client's usual policy,
     * such as RetryPolicy::none() for a check that must answer at once.
     */
    public function withRetries(RetryPolicy $policy): static
    {
        $client = clone $this;
        $client->retryPolicyOverride = $policy;

        return $client;
    }

    /**
     * A copy that returns a redirect as it is instead of following it, for
     * a request whose credentials must not reach another host.
     */
    public function withoutRedirects(): static
    {
        $client = clone $this;
        $client->followsRedirects = false;

        return $client;
    }

    /**
     * A copy that sends bodies another way, for the one endpoint that takes
     * a form or files.
     */
    public function withBodyFormat(BodyFormat $format): static
    {
        $client = clone $this;
        $client->bodyFormatOverride = $format;

        return $client;
    }

    /**
     * Throws the client's error for a response got some other way, such as
     * from `send()` after handling a status of its own. Needs no credentials.
     *
     * @throws ApiRequestFailed
     */
    public static function check(Response $response, string $path = ''): Response
    {
        return (new static(new ApiCredentials('')))->ensureSuccessful($response, $path);
    }

    /**
     * The API's name as people know it, used in error messages.
     */
    abstract public function name(): string;

    /**
     * The URL every relative path is added to.
     */
    abstract protected function baseUrl(): string;

    /**
     * Other hosts the API itself serves files from, which may be sent the
     * credentials as well as the base URL's host.
     *
     * @return array<int, string>
     */
    protected function credentialedHosts(): array
    {
        return [];
    }

    protected function authentication(): Authentication
    {
        return Authentication::bearer($this->credentials->token);
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::named('error.message', 'message', 'error');
    }

    /**
     * How `paginate()` and `lazy()` walk the API's lists, when it has one style.
     */
    protected function pagination(): ?Pagination
    {
        return null;
    }

    /**
     * How failed requests are retried. By default only what cannot do harm twice
     * is retried: reads that hit a 503 or could not connect, and any request the
     * API rate-limited with a short Retry-After. Override to return
     * RetryPolicy::none() or a custom policy.
     */
    protected function retryPolicy(): RetryPolicy
    {
        return RetryPolicy::safe();
    }

    protected function timeout(): int
    {
        return 30;
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Json;
    }

    /**
     * Last changes to every request, such as an API version header.
     */
    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request;
    }

    /**
     * Whether a response is an error, for APIs that report some errors with
     * HTTP 200.
     */
    protected function isFailure(Response $response): bool
    {
        return ! $response->successful();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null);
    }

    /**
     * The words of the exception thrown when the API can't be reached.
     */
    protected function unreachableMessage(ConnectionException $exception): string
    {
        return $exception->getMessage();
    }

    /**
     * Whether requests say they accept JSON; some APIs are called without
     * an Accept header.
     */
    protected function acceptsJson(): bool
    {
        return true;
    }

    /**
     * The media type a JSON body is sent as, for APIs with their own (JSON:API).
     */
    protected function jsonContentType(): string
    {
        return 'application/json';
    }

    /**
     * The query as a ready-made string, for APIs that read it differently
     * from `http_build_query()` (see `QueryString`); null sends it as usual.
     *
     * @param  array<string, mixed>  $query  already through `encodeQuery()` and authentication
     */
    protected function queryString(array $query): ?string
    {
        return null;
    }

    /**
     * @param  array<mixed>  $body
     * @return array<mixed>|object an object for a JSON body that must be `{}`
     */
    protected function encodeBody(array $body): array|object
    {
        return $body;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, $query);
    }

    /**
     * @param  array<mixed>|null  $body  null sends no body
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function post(string $path, ?array $body = null, array $query = []): array
    {
        return $this->request('POST', $path, $query, $body);
    }

    /**
     * @param  array<mixed>|null  $body  null sends no body
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function put(string $path, ?array $body = null, array $query = []): array
    {
        return $this->request('PUT', $path, $query, $body);
    }

    /**
     * @param  array<mixed>|null  $body  null sends no body
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function patch(string $path, ?array $body = null, array $query = []): array
    {
        return $this->request('PATCH', $path, $query, $body);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body  null sends no body
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function delete(string $path, array $query = [], ?array $body = null): array
    {
        return $this->request('DELETE', $path, $query, $body);
    }

    /**
     * Sends the request and returns its decoded JSON body (empty when there
     * is none).
     *
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body  null sends no body
     * @param  array<string, string>  $headers
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, array $headers = []): array
    {
        $response = $this->ensureSuccessful($this->send($method, $path, $query, $body, $headers), $path);

        return (array) ($response->json() ?? []);
    }

    /**
     * Sends the request and returns the response as it came, error or not.
     *
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body  null sends no body
     * @param  array<string, string>  $headers
     *
     * @throws ApiUnreachable
     */
    public function send(string $method, string $path, array $query = [], ?array $body = null, array $headers = []): Response
    {
        return $this->sendWith($this->pendingRequest(method: $method), $method, $path, $query, $body, $headers);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body
     * @param  array<string, string>  $headers
     *
     * @throws ApiUnreachable
     */
    private function sendWith(PendingRequest $request, string $method, string $path, array $query, ?array $body, array $headers): Response
    {
        $url = $this->url($path);
        $query = $this->encodeQuery($query);

        if ($this->isOnBaseHost($url)) {
            [$request, $query] = $this->authentication()->apply($request, $query);
        }

        $options = [];
        $queryString = $query === [] ? null : $this->queryString($query);

        if ($queryString === null && $query !== [] && str_contains($url, '?')) {
            $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        if ($queryString !== null) {
            $url .= $queryString === '' ? '' : (str_contains($url, '?') ? '&' : '?').$queryString;
        } elseif ($query !== []) {
            $options['query'] = $query;
        }

        if ($headers !== []) {
            $request = $request->replaceHeaders($headers);
        }

        if ($body !== null) {
            $format = $this->bodyFormatOverride ?? $this->bodyFormat();

            if ($format === BodyFormat::Json) {
                $request = $request->withBody(json_encode($this->encodeBody($body), JSON_THROW_ON_ERROR), $this->jsonContentType());
            } else {
                $request = $format->apply($request);
                $options[$format->option()] = $this->encodeBody($body);
            }
        }

        $started = hrtime(true);

        try {
            $response = $request->send(strtoupper($method), $url, $options);
        } catch (ConnectionException $e) {
            $this->reportCall($method, $url, null, $started);

            throw new ApiUnreachable($this->unreachableMessage($e), 0, $e);
        }

        $this->reportCall($method, $url, $response, $started);

        return $response;
    }

    /**
     * Tells the app how the call went: see ApiCallFinished.
     */
    private function reportCall(string $method, string $url, ?Response $response, int|float $started): void
    {
        Event::dispatch(new ApiCallFinished(
            client: $this->name(),
            clientClass: static::class,
            method: strtoupper($method),
            host: (string) parse_url($url, PHP_URL_HOST),
            status: $response?->status(),
            failed: $response === null || $this->isFailure($response),
            milliseconds: (hrtime(true) - $started) / 1e6,
        ));
    }

    /**
     * Several GETs at once, each a path (with its own query string if it
     * needs one), keyed as given. A request that could not connect comes
     * back as its exception; nothing throws.
     *
     * @param  array<array-key, string>  $paths
     * @return array<array-key, Response|ConnectionException>
     */
    public function getMany(array $paths): array
    {
        $started = hrtime(true);

        $responses = Http::pool(function (Pool $pool) use ($paths): array {
            $requests = [];

            foreach ($paths as $key => $path) {
                $url = $this->url($path);
                $request = $this->pendingRequest(base: $pool->as((string) $key), method: 'GET');

                if ($this->isOnBaseHost($url)) {
                    [$request] = $this->authentication()->apply($request, []);
                }

                $requests[] = $request->get($url);
            }

            return $requests;
        });

        foreach ($responses as $key => $response) {
            $this->reportCall('GET', $this->url($paths[$key]), $response instanceof Response ? $response : null, $started);
        }

        return $responses;
    }

    /**
     * Sends a body that is already encoded (a file, a multipart/related
     * upload, a stream), and returns the response as it came.
     *
     * @param  array<string, mixed>  $query
     *
     * @throws ApiUnreachable
     */
    public function sendBody(string $method, string $path, StreamInterface|string $content, string $contentType, array $query = []): Response
    {
        return $this->sendWith($this->pendingRequest(method: $method)->withBody($content, $contentType), $method, $path, $query, null, []);
    }

    /**
     * Returns the response when it is a success, and otherwise throws the
     * error in the client's own words. `$path` is what was asked for, for
     * clients whose errors name it.
     *
     * @throws ApiRequestFailed
     */
    public function ensureSuccessful(Response $response, string $path = ''): Response
    {
        if (! $this->isFailure($response)) {
            return $response;
        }

        $message = $this->errorFormat()->describe($this->name(), $response, $path);

        throw $response->status() === 429 ? new ApiRateLimited($message, $response) : new ApiRequestFailed($message, $response);
    }

    /**
     * Every item of a list, following its pages, up to `$limit`.
     *
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function paginate(string $path, array $query = [], int $limit = PHP_INT_MAX, ?Pagination $pagination = null): array
    {
        return $this->lazy($path, $query, $pagination, $limit)->take($limit)->values()->all();
    }

    /**
     * The items of a list, fetching each page only when it is reached.
     *
     * @param  array<string, mixed>  $query
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function lazy(string $path, array $query = [], ?Pagination $pagination = null, int $limit = PHP_INT_MAX): LazyCollection
    {
        $pagination ??= $this->pagination() ?? throw new LogicException('['.static::class.'] has no pagination: pass one to paginate() or lazy().');

        return LazyCollection::make(function () use ($path, $query, $pagination, $limit) {
            $count = 0;
            $page = new NextPage($pagination->firstPage($query, $limit));

            while ($page !== null && $count < $limit) {
                $response = $this->ensureSuccessful($this->send('GET', $page->url ?? $path, $page->url === null ? $page->query : []), $page->url ?? $path);

                foreach ($pagination->items($response) as $item) {
                    yield $item;
                    $count++;
                }

                $page = $pagination->nextPage($response, $page->query, max(0, $limit - $count));
            }
        });
    }

    /**
     * Runs a GraphQL query and returns its `data`. Errors in the body are
     * failures even when the HTTP status is 200.
     *
     * @param  array<string, mixed>  $variables
     * @return array<mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function graphql(string $query, array $variables = [], string $path = ''): array
    {
        $response = $this->send('POST', $path, body: ['query' => $query, 'variables' => $variables === [] ? new \stdClass : $variables]);

        if (! empty($response->json('errors'))) {
            throw new ApiRequestFailed($this->errorFormat()->describe($this->name(), $response, $path), $response);
        }

        return (array) ($this->ensureSuccessful($response, $path)->json('data') ?? []);
    }

    /**
     * Fetches a file as raw bytes; unlike the other requests it does not ask
     * for JSON.
     *
     * @param  array<string, mixed>  $query
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     * @throws ResponseTooLarge
     */
    public function download(string $path, array $query = [], int $maxBytes = PHP_INT_MAX, string $defaultMimeType = 'application/octet-stream'): DownloadedFile
    {
        $request = $this->pendingRequest(acceptJson: false, method: 'GET')->withOptions(['stream' => true]);
        $response = $this->ensureSuccessful($this->sendWith($request, 'GET', $path, $query, null, []), $path);
        $declaredLength = $response->header('Content-Length');

        if (ctype_digit($declaredLength) && (int) $declaredLength > $maxBytes) {
            throw new ResponseTooLarge((int) $declaredLength, $maxBytes);
        }

        $content = $this->readAtMost($response->toPsrResponse()->getBody(), $maxBytes);

        return new DownloadedFile($content, trim(explode(';', $response->header('Content-Type'))[0]) ?: $defaultMimeType);
    }

    /**
     * The full URL for a path; a full URL is kept as it is.
     */
    public function url(string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        $base = $this->baseUrl();

        return $path === '' ? $base : rtrim($base, '/').'/'.ltrim($path, '/');
    }

    /**
     * The request every call starts from; `prepare()` comes last, so a
     * client can replace the Accept header.
     */
    /**
     * Read a response body, stopping as soon as it grows past the byte limit.
     *
     * @throws ResponseTooLarge
     */
    private function readAtMost(StreamInterface $stream, int $maxBytes): string
    {
        $content = '';

        if ($stream->isSeekable()) {
            $stream->rewind();
        }

        while (! $stream->eof()) {
            $content .= $stream->read(65536);

            if (strlen($content) > $maxBytes) {
                $stream->close();

                throw new ResponseTooLarge(strlen($content), $maxBytes);
            }
        }

        return $content;
    }

    /**
     * Whether a URL points at the API's own host, so credentials may be sent to it.
     */
    private function isOnBaseHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $baseHost = parse_url($this->baseUrl(), PHP_URL_HOST);

        if (! is_string($host) || ! is_string($baseHost)) {
            return true;
        }

        return in_array(strtolower($host), array_map('strtolower', [$baseHost, ...$this->credentialedHosts()]), true);
    }

    private function pendingRequest(bool $acceptJson = true, ?PendingRequest $base = null, ?string $method = null): PendingRequest
    {
        $request = ($base ?? Http::createPendingRequest())->timeout($this->timeoutOverride ?? $this->timeout());

        if (! $this->followsRedirects) {
            $request = $request->withoutRedirecting();
        }

        if ($acceptJson && $this->acceptsJson()) {
            $request = $request->acceptJson();
        }

        return $this->prepare(($this->retryPolicyOverride ?? $this->retryPolicy())->apply($request, $method));
    }
}
