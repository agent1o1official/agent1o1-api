<?php

namespace App\Services\Triggers\Push;

use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use Agent1o1\Toolbox\Triggers\Contracts\ProviderIngress;
use Agent1o1\Toolbox\Triggers\Contracts\PushTriggerSource;
use App\Models\Triggers\Trigger;
use Illuminate\Contracts\Container\Container;

/**
 * The providers that can push events to triggers: one source and one ingress
 * each. Both are discovered in this folder (see `config/toolbox.php`), so a
 * new provider only needs its two classes.
 */
class PushSources
{
    /**
     * @var array<string, PushTriggerSource>
     */
    private array $sources = [];

    /**
     * @var array<string, ProviderIngress>
     */
    private array $ingresses = [];

    public function __construct(Container $container, NodeManifest $manifest)
    {
        foreach ($manifest->implementations(PushTriggerSource::class) as $class) {
            $source = $container->make($class);
            $this->sources[$source->provider()] = $source;
        }

        foreach ($manifest->implementations(ProviderIngress::class) as $class) {
            $ingress = $container->make($class);
            $this->ingresses[$ingress->provider()] = $ingress;
        }
    }

    /**
     * The source that can push events to the trigger, if its provider is on.
     */
    public function forTrigger(Trigger $trigger): ?PushTriggerSource
    {
        foreach ($this->sources as $source) {
            if ($source->isEnabled() && $source->supports($trigger)) {
                return $source;
            }
        }

        return null;
    }

    /**
     * The source for a provider key.
     */
    public function source(string $provider): ?PushTriggerSource
    {
        return $this->sources[$provider] ?? null;
    }

    /**
     * The ingress for a provider key, only while that provider's push is on.
     */
    public function ingress(string $provider): ?ProviderIngress
    {
        $source = $this->sources[$provider] ?? null;

        return $source !== null && $source->isEnabled() ? ($this->ingresses[$provider] ?? null) : null;
    }

    /**
     * Whether any provider's push is on.
     */
    public function anyEnabled(): bool
    {
        foreach ($this->sources as $source) {
            if ($source->isEnabled()) {
                return true;
            }
        }

        return false;
    }
}
