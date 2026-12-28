<?php

declare(strict_types=1);

use Tests\Support\Architecture\CacheShapeReader;
use Tests\Support\Architecture\CacheWriteReader;
use Tests\Support\CachedLineExample;
use Tests\Support\CachedOrderExample;
use Tests\Support\CachedStatusExample;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Cache;\nuse Tests\\Support\\CachedOrderExample;\nuse Tests\\Support\\CachedStatusExample;\n";
$read = static function (string $value) use ($head): array {
    $write = CacheWriteReader::writes($head . "final class A { private function make(): CachedOrderExample {} public function a(int \$n, \$raw): void { Cache::put('a', {$value}); } }\n")[0];

    return new CacheShapeReader(['Tests\Support\\'])->of($write['value'], $write['class'], $write['function'], $write['names']);
};

it('reads the classes a value declares', function (string $value, array $classes) use ($read): void {
    expect($read($value))->toBe(['classes' => $classes, 'unknown' => []]);
})->with([
    'scalars and arrays' => ["[1, 'a', \$n, mb_strtoupper('a'), (string) \$n, true]", []],
    'a new object' => ['new CachedOrderExample()', [CachedOrderExample::class]],
    'a static factory' => ['CachedOrderExample::empty()', [CachedOrderExample::class]],
    'a method of this class' => ['$this->make()', [CachedOrderExample::class]],
    'an enum case' => ['CachedStatusExample::OPEN', [CachedStatusExample::class]],
    'a closure' => ['fn (): ?CachedOrderExample => null', [CachedOrderExample::class]],
    'both branches' => ['$n > 0 ? new CachedOrderExample() : null', [CachedOrderExample::class]],
]);

it('says what the source does not declare', function (string $value) use ($read): void {
    expect($read($value)['unknown'])->toHaveCount(1);
})->with([
    'an untyped parameter' => ['$raw'],
    'a local variable' => ['$value'],
    'a closure without a return type' => ['fn () => 1'],
    'a mixed return' => ['fn (): mixed => 1'],
    'a call on a value' => ['$n->make()'],
    'a helper that returns anything' => ['config("a")'],
]);

it('reads the classes the properties of a project class hold, the items of its arrays too', function (): void {
    $found = new CacheShapeReader(['Tests\Support\\'])->nested(CachedOrderExample::class);

    expect($found['classes'])->toContain(CachedStatusExample::class)
        ->toContain(CachedLineExample::class)
        ->and($found['unknown'])->toBe([]);
});
