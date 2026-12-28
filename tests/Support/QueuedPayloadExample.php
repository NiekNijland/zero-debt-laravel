<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;

final class QueuedPayloadExample implements ShouldQueue
{
    public string $note = '';

    public function __construct(public readonly int $orderId, public readonly string $reference)
    {
    }
}
