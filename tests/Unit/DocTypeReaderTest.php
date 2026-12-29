<?php

declare(strict_types=1);

use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use Tests\Support\Architecture\DocTypeReader;
use Tests\Support\CachedOrderExample;

uses()->group('arch');

$names = ['imports' => ['CachedOrderExample' => CachedOrderExample::class], 'namespace' => 'App'];
$shape = static function (string $type) use ($names): array {
    $stated = DocTypeReader::returned('/** @return ' . $type . ' */');

    return $stated instanceof TypeNode ? DocTypeReader::shape($stated, $names) : ['classes' => [], 'unknown' => ['no tag']];
};

it('proves scalars and arrays of them', function (string $type) use ($shape): void {
    expect($shape($type))->toBe(['classes' => [], 'unknown' => []]);
})->with(['int', '?string', 'int|false', 'list<int>', 'array<string, list<bool>>', 'non-empty-list<non-empty-string>', 'string[]', "array{a: int, b?: 'x'|'y'}", 'list{int, string}', 'int<0, 10>', 'array{}']);

it('names the classes a shape holds', function (string $type) use ($shape): void {
    expect($shape($type))->toBe(['classes' => [CachedOrderExample::class], 'unknown' => []]);
})->with(['CachedOrderExample', 'list<CachedOrderExample>', 'array{order: CachedOrderExample|null}', '\Tests\Support\CachedOrderExample[]']);

it('refuses what can hold any object', function (string $type) use ($shape): void {
    expect($shape($type)['unknown'])->not->toBe([]);
})->with(['mixed', 'array', 'object', 'list<mixed>', 'array<int, object>', 'array{a: int, ...}', 'iterable', 'Rows', 'Closure(): int', '$this']);

it('reads the tag of a parameter or a property, and nothing from an empty docblock', function (): void {
    expect((string) DocTypeReader::variable("/**\n * @param list<int> \$a\n * @param list<string> \$b\n */", 'b'))->toBe('list<string>')
        ->and((string) DocTypeReader::variable('/** @var list<int> */', 'b'))->toBe('list<int>')
        ->and(DocTypeReader::variable('', 'b'))->toBeNull()
        ->and(DocTypeReader::returned('/' . '/ no docblock'))->toBeNull();
});
