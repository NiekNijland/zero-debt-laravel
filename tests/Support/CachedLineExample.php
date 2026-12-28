<?php

declare(strict_types=1);

namespace Tests\Support;

final readonly class CachedLineExample
{
    public function __construct(public string $sku, public int $quantity)
    {
    }
}
