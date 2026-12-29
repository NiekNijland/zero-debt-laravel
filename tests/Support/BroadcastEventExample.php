<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Override;

final class BroadcastEventExample implements ShouldBroadcast
{
    public function __construct(public QueuedAddressExample $address)
    {
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return ['orders'];
    }
}
