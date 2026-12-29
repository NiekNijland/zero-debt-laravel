<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class QueuedNotificationExample extends Notification implements ShouldQueue
{
    public function __construct(public QueuedAddressExample $address)
    {
    }
}
