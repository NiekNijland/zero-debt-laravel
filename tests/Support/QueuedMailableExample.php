<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;

final class QueuedMailableExample extends Mailable implements ShouldQueue
{
    public function __construct(public QueuedAddressExample $address)
    {
    }
}
