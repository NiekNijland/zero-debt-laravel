<?php

declare(strict_types=1);

namespace Tests\Support\PHPStan;

use Pest\Expectation;
use Pest\PendingCalls\TestCall;

/**
 * @mixin TestCall
 */
final readonly class PestArchCall
{
    /**
     * @return Expectation<mixed>
     */
    public function expect(mixed $value): Expectation
    {
        return new Expectation($value);
    }
}
