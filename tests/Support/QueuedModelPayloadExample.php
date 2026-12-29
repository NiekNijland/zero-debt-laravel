<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Queue\SerializesModels;

final class QueuedModelPayloadExample implements ShouldQueue
{
    use SerializesModels;

    /**
     * @param Collection<int, User> $watchers
     */
    public function __construct(public User $owner, public Collection $watchers)
    {
    }
}
