<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Support\Arrayable;
use Override;

/**
 * @implements Arrayable<int, int>
 */
final class CachedRowsExample implements Arrayable
{
    /**
     * @return list<array{id: int}>
     */
    public static function shaped(): array
    {
        return [['id' => 1]];
    }

    #[Override]
    public function toArray(): array
    {
        return [];
    }
}
