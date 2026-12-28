<?php

declare(strict_types=1);

namespace Tests\Support;

final readonly class QueuedAddressExample
{
    public function __construct(public string $street, public string $city)
    {
    }
}
