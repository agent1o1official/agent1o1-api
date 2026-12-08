<?php

namespace App\Events\Assistant;

use App\Broadcasting\SignalEvent;
use App\Services\Assistant\Branding\Brand;
use Illuminate\Broadcasting\Channel;

/**
 * Tells open frontends to refetch `/app-config` after a rename, so the new
 * name shows without a reload. Public channel: the brand is public data.
 */
class BrandChanged extends SignalEvent
{
    public const string CHANNEL = 'app-config';

    public function __construct(public Brand $brand) {}

    /**
     * @return array<int, Channel>
     */
    protected function channels(): array
    {
        return [new Channel(self::CHANNEL)];
    }

    public function broadcastAs(): string
    {
        return 'brand.changed';
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return ['brand' => $this->brand->toArray()];
    }
}
