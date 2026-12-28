<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use Illuminate\Queue\SerializesModels;

final class ShippedEventExample
{
    use SerializesModels;

    public function __construct(public User $owner, public QueuedAddressExample $address)
    {
    }
}
