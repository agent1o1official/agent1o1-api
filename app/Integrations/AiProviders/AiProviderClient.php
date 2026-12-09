<?php

namespace App\Integrations\AiProviders;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * An AI provider's own API (OpenAI, Anthropic, Gemini, Azure and the
 * OpenAI-compatible rest), called by full URL to check a key or list its
 * models. Providers send keys differently, so the stored `auth` field names
 * the style: `bearer` (the default), `anthropic`, `gemini`, `api-key`,
 * `query` or `none`. A blank key is sent as no key at all.
 */
class AiProviderClient extends ApiClient
{
    /**
     * @param  'bearer'|'anthropic'|'gemini'|'api-key'|'query'|'none'|string  $auth
     */
    public static function using(string $auth, ?string $key, string $label): static
    {
        return static::withToken((string) $key, ['auth' => $auth, 'label' => $label]);
    }

    public function name(): string
    {
        return $this->credentials->value('label') ?: 'The AI provider';
    }

    protected function baseUrl(): string
    {
        return '';
    }

    protected function authentication(): Authentication
    {
        $key = $this->credentials->token;

        if ($key === '') {
            return Authentication::none();
        }

        return match ($this->credentials->value('auth')) {
            'anthropic' => Authentication::headers(['x-api-key' => $key, 'anthropic-version' => '2023-06-01']),
            'gemini' => Authentication::header('x-goog-api-key', $key),
            'api-key' => Authentication::header('api-key', $key),
            'query' => Authentication::query('key', $key),
            'none' => Authentication::none(),
            default => Authentication::bearer($key),
        };
    }
}
