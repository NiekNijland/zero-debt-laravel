<?php

declare(strict_types=1);

use Tests\Support\Architecture\DeclaredTypeReader;
use Tests\Support\Architecture\ReflectedShapeReader;
use Tests\Support\CachedRowsExample;
use Tests\Support\CachedStatusExample;

uses()->group('arch');

$reader = static fn (): ReflectedShapeReader => new ReflectedShapeReader(new DeclaredTypeReader(['Tests\\']));

it('reads what a method returns, an array only with its shape', function () use ($reader): void {
    expect(CachedRowsExample::shaped())->toBe([['id' => 1]])
        ->and(new CachedRowsExample()->toArray())->toBe([]);

    expect($reader()->method(CachedRowsExample::class, 'shaped'))->toBe(['classes' => [], 'unknown' => []])
        ->and($reader()->method(CachedRowsExample::class, 'toArray')['unknown'])->toHaveCount(1)
        ->and($reader()->method(CachedRowsExample::class, 'missing')['unknown'])->toHaveCount(1);
});

it('reads what a function returns and what a constant holds', function () use ($reader): void {
    expect($reader()->call('mb_strlen')['unknown'])->toBe([])
        ->and($reader()->call('array_column')['unknown'])->toHaveCount(1)
        ->and($reader()->call('no_such_function')['unknown'])->toHaveCount(1)
        ->and($reader()->constant('PHP_INT_MAX'))->toBe(['classes' => [], 'unknown' => []])
        ->and($reader()->constant(CachedStatusExample::class . '::OPEN')['classes'])->toBe([CachedStatusExample::class]);
});
