<?php

namespace Agent1o1\Inference\Exceptions;

use RuntimeException;

/**
 * Nothing a model call could run on has a key: no platform key for any of
 * its providers, and no key of the workspace's or member's own that covers
 * them. Thrown before any request is sent, so a keyless call never reaches a
 * provider. An operator problem rather than a member's: see
 * `model-catalog:check-defaults` and the admin's model page. Mapped to a 503
 * response in `bootstrap/app.php`; a queued assistant turn fails with this
 * message and the `model_not_set_up` code.
 */
class ModelNotSetUpException extends RuntimeException
{
    /**
     * @param  array<int, string>  $providers  the providers the call could have run on, for logs only
     */
    public function __construct(string $message, public readonly array $providers = [])
    {
        parent::__construct($message);
    }

    /**
     * @param  array<int, string>  $providers
     */
    public static function forProviders(array $providers): self
    {
        return new self('This model isn\'t set up yet: none of the providers it runs on has a key. Pick another model, or ask an admin to add a provider key.', array_values($providers));
    }

    /**
     * @return array{providers: array<int, string>}
     */
    public function context(): array
    {
        return ['providers' => $this->providers];
    }
}
