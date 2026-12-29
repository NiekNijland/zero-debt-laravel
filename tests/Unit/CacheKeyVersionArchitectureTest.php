<?php

declare(strict_types=1);

use Tests\Support\Architecture\CacheKeyVersionGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Cache;\n";
$guard = static fn (): CacheKeyVersionGuard => new CacheKeyVersionGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app', 'shapes.json', ['App\\', 'Tests\Support\\']);
$recorded = static function (string $source) use ($guard): array {
    preg_match_all('/add "(.+)": "([0-9a-f]+)" to/', implode("\n", $guard()->inSource($source)), $matches, PREG_SET_ORDER);

    return array_column($matches, 2, 1);
};

dataset('cache keys without a version', [
    'a plain key' => ["Cache::put('orders', 1);\n"],
    'a kept store' => ["\$c = Cache::store('x'); \$c->put('orders', 1);\n"],
    'named arguments' => ["Cache::put(value: 'a:v1', key: 'orders');\n"],
    'a key that is a variable' => ["Cache::put(\$key, 1);\n"],
    'a word that starts with v' => ["Cache::put('orders:valid', 1);\n"],
    'a version that is a variable' => ["Cache::put('orders:v' . \$version, 1);\n"],
    'a number without the v' => ["Cache::put('orders:2', 1);\n"],
]);

it('detects a cache key that carries no version', function (string $source) use ($guard, $head): void {
    $violations = $guard()->inSource($head . $source);

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain('without a version');
})->with('cache keys without a version');

it('detects a shape that changed under the same version, and accepts it under a new one', function (string $before, string $after) use ($guard, $head, $recorded): void {
    $committed = $recorded($head . $before);
    $violations = $guard()->inSource($head . $after, $committed);

    expect($committed)->toHaveCount(1)
        ->and($guard()->inSource($head . $before, $committed))->toBe([])
        ->and($violations)->toHaveCount(1)
        ->and($violations[0])->toContain('raise the version in the key');
})->with([
    'another field' => ["Cache::put('orders:v1', ['id' => 1]);\n", "Cache::put('orders:v1', ['uuid' => 1]);\n"],
    'a closure that builds more' => ["Cache::remember('orders:v1', 60, fn (): array => ['a']);\n", "Cache::remember('orders:v1', 60, fn (): array => ['a', 'b']);\n"],
    'a method of the class the closure calls' => ["final class A { public function a(): void { Cache::remember('orders:v1', 60, fn (): array => \$this->rows()); } private function rows(): array { return ['a']; } }\n", "final class A { public function a(): void { Cache::remember('orders:v1', 60, fn (): array => \$this->rows()); } private function rows(): array { return ['b']; } }\n"],
]);

it('asks for the fingerprint of a new key and refuses a line that no write uses', function () use ($guard, $head): void {
    expect($guard()->inSource($head . "Cache::put('orders:v2', 1);\n")[0])->toContain('has no recorded fingerprint')
        ->and($guard()->inSource("<?php\n", ['orders:v1' => 'abc'])[0])->toContain('belongs to no cache write');
});

it('reads the key by its name, wherever it stands', function () use ($head, $recorded): void {
    expect(array_keys($recorded($head . "Cache::put(value: 1, key: 'a:v1');\n")))->toBe(['a:v1']);
});

it('reads the version from a constant, an interpolation and sprintf', function (string $source, string $template) use ($head, $recorded): void {
    expect(array_keys($recorded($head . $source)))->toBe([$template]);
})->with([
    'a constant of the class' => ["final class A { private const int VERSION = 3; public function a(int \$id): void { Cache::put('order:v' . self::VERSION . ':' . \$id, 1); } }\n", 'order:v3:*'],
    'an interpolation' => ["Cache::put(\"order:v1:{\$id}\", 1);\n", 'order:v1:*'],
    'sprintf' => ["Cache::put(sprintf('order:v1:%d', \$id), 1);\n", 'order:v1:*'],
]);

it('accepts a comment or a layout change under the same version', function () use ($guard, $head, $recorded): void {
    $committed = $recorded($head . "Cache::put('a:v1', ['id' => 1]);\n");

    expect($guard()->inSource($head . "Cache::put('a:v1', [\n    " . '//' . " the id\n    'id' => 1,\n]);\n", $committed))->toBe([]);
});

it('reads the committed fingerprints of a tree under a dot directory', function () use ($head, $recorded): void {
    $write = $head . "Cache::put('a:v1', 1);\n";
    $root = SourceSandbox::create(['app/Warm.php' => $write, 'shapes.json' => json_encode($recorded($write), JSON_THROW_ON_ERROR), 'app/Bare.php' => $head . "Cache::put('b', 1);\n"], prefix: '.checkout-');

    try {
        $violations = new CacheKeyVersionGuard(new PhpFileInspector(), $root, 'app', 'shapes.json', ['App\\'])->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Bare.php:4: put()');
});

it('versions every cache key of the application and records the shape it writes', function (): void {
    expect(new CacheKeyVersionGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app', 'tests/Fixtures/cache-shapes.json', ['App\\'])->violations())->toBe([]);
});
