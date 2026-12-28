<?php

declare(strict_types=1);

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use Tests\Support\Architecture\DeclaredTypeReader;
use Tests\Support\CachedLineExample;
use Tests\Support\CachedOrderExample;

uses()->group('arch');

$reader = static fn (): DeclaredTypeReader => new DeclaredTypeReader(['Tests\\']);

it('reads the classes a written type names, and says what it cannot know', function () use ($reader): void {
    expect($reader()->type(new NullableType(new Name(CachedOrderExample::class)), null, 'x')['classes'])->toBe([CachedOrderExample::class])
        ->and($reader()->type(new Identifier('array'), null, 'x'))->toBe(['classes' => [], 'unknown' => []])
        ->and($reader()->type(new Identifier('mixed'), null, 'x')['unknown'])->toBe(['the type mixed, which can hold any object'])
        ->and($reader()->type(null, null, 'no type')['unknown'])->toBe(['no type']);
});

it('reads the classes the properties of a project class declare', function () use ($reader): void {
    expect($reader()->nested(CachedOrderExample::class)['classes'])->toContain(CachedLineExample::class)
        ->and($reader()->isProject(CachedOrderExample::class))->toBeTrue()
        ->and($reader()->isProject(ArrayObject::class))->toBeFalse();
});
