<?php

declare(strict_types=1);

namespace Tests\Support;

final readonly class CachedOrderExample
{
    /**
     * @param list<CachedLineExample> $lines
     */
    public function __construct(public CachedStatusExample $status, public array $lines)
    {
    }

    public static function empty(): self
    {
        return new self(CachedStatusExample::OPEN, []);
    }
}
