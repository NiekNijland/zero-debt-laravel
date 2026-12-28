<?php

declare(strict_types=1);

use Tests\Support\Architecture\CacheAllowlistGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\CachedLineExample;
use Tests\Support\CachedOrderExample;
use Tests\Support\CachedRowsExample;
use Tests\Support\CachedStatusExample;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Cache;\nuse Illuminate\\Contracts\\Cache\\Repository;\nuse Illuminate\\Cache\\Repository as Store;\nuse App\\Models\\User;\nuse Tests\\Support\\CachedOrderExample;\n";
$closed = ['serializable_classes' => false];
$guard = static fn (array $config): CacheAllowlistGuard => new CacheAllowlistGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app', $config, ['App\\', 'Tests\Support\\']);

dataset('cache writes and configs that lose or build objects', [
    'a config without the key' => [[], "<?php\n", "must set 'serializable_classes'"],
    'a config that allows every class' => [['serializable_classes' => true], "<?php\n", "must set 'serializable_classes'"],
    'an object while the config allows none' => [$closed, $head . "Cache::put('a', new CachedOrderExample());\n", 'CachedOrderExample, which serializable_classes does not list'],
    'an object from a closure' => [$closed, $head . "Cache::remember('a', 60, fn (): CachedOrderExample => CachedOrderExample::empty());\n", 'which serializable_classes does not list'],
    'an object inside an array' => [$closed, $head . "Cache::forever('a', ['order' => new CachedOrderExample()]);\n", 'which serializable_classes does not list'],
    'a listed class that holds a class that is not listed' => [['serializable_classes' => [CachedOrderExample::class, CachedStatusExample::class]], "<?php\n", 'holds Tests\Support\CachedLineExample, which is not listed'],
    'a value the source does not type' => [$closed, $head . "Cache::put('a', \$value);\n", 'cache arrays and scalars'],
    'a store kept in a variable' => [$closed, $head . "\$c = Cache::store('x');\n\$c->put('a', new CachedOrderExample());\n", 'CachedOrderExample'],
    'a store kept in a variable of a variable, used in a closure' => [$closed, $head . "function a(): void { \$c = Cache::tags(['x']); \$d = \$c; (function () use (\$d): void { \$d->put('a', new CachedOrderExample()); })(); }\n", 'CachedOrderExample'],
    'a store kept in a property' => [$closed, $head . "final class A { private \$s; public function a(): void { \$this->s = Cache::store('x'); \$this->s->put('a', new CachedOrderExample()); } }\n", 'CachedOrderExample'],
    'a repository from resolve()' => [$closed, $head . "resolve(Repository::class)->put('a', new CachedOrderExample());\n", 'CachedOrderExample'],
    'a repository from the container' => [$closed, $head . "app()->make(Store::class)->forever('a', new CachedOrderExample());\napp('cache');\n", 'CachedOrderExample'],
    'named arguments in another order' => [$closed, $head . "Cache::put(value: new CachedOrderExample(), key: 'a');\n", 'CachedOrderExample'],
    'a named callback' => [$closed, $head . "Cache::remember(callback: fn (): CachedOrderExample => CachedOrderExample::empty(), key: 'a', ttl: 1);\n", 'CachedOrderExample'],
    'an arrow function typed as array that returns an object' => [$closed, $head . "Cache::remember('a', 1, fn (): array => [new CachedOrderExample()]);\n", 'CachedOrderExample'],
    'a closure typed as array that collects objects in a variable' => [$closed, $head . "Cache::rememberForever('a', function (): array { \$rows = []; \$rows[] = new CachedOrderExample(); return \$rows; });\n", 'CachedOrderExample'],
    'array_map with a closure that builds objects' => [$closed, $head . "Cache::put('a', array_map(fn (int \$id) => new CachedOrderExample(), [1]));\n", 'CachedOrderExample'],
    'array_map with a first-class callable' => [$closed, $head . "Cache::put('a', array_map(CachedOrderExample::empty(...), [1]));\n", 'CachedOrderExample'],
    'objects passed through array_values' => [$closed, $head . "Cache::put('a', array_values([new CachedOrderExample()]));\n", 'CachedOrderExample'],
    'an object behind ??' => [$closed, $head . "Cache::put('a', null ?? new CachedOrderExample());\n", 'CachedOrderExample'],
    'an object cast' => [$closed, $head . "Cache::put('a', (object) []);\n", 'stdClass'],
    'models collected with ->all()' => [$closed, $head . "Cache::remember('a', 1, fn (): array => User::query()->get()->all());\n", 'a method call on a value'],
    'a model turned into an array' => [$closed, $head . "Cache::remember('a', 1, fn (): array => \$user->toArray());\n", 'a method call on a value'],
    'a closure that only says array' => [$closed, $head . "Cache::remember('a', 1, fn (): array => \$this->rows);\n", 'a value whose type the source does not declare'],
    'a typed array without a shape' => [$closed, $head . "function a(array \$rows): void { Cache::put('a', \$rows); }\n", 'no docblock proves'],
    'a shape that allows anything' => [$closed, $head . "/** @param array<string, mixed> \$rows */\nfunction a(array \$rows): void { Cache::put('a', \$rows); }\n", 'mixed'],
    'a shape that names a class' => [$closed, $head . "/** @param list<CachedOrderExample> \$rows */\nfunction a(array \$rows): void { Cache::put('a', \$rows); }\n", 'CachedOrderExample, which serializable_classes does not list'],
    'an open array shape' => [$closed, $head . "Cache::put('a', /** @return array{id: int, ...} */ fn (): array => ids());\n", 'an open array shape'],
    'an array cast' => [$closed, $head . "Cache::put('a', (array) \$user);\n", 'an (array) cast'],
    'a column of objects' => [$closed, $head . "Cache::put('a', array_column(\$rows, 'x'));\n", 'array_column()'],
    'decoded JSON' => [$closed, $head . "Cache::put('a', json_decode('{}'));\n", 'json_decode()'],
    'a method of another class that only says array' => [$closed, $head . ("Cache::put('a', \\" . CachedRowsExample::class . '::toArray());
'), 'no docblock'],
    'objects pushed by reference' => [$closed, $head . "Cache::put('a', function (): array { \$rows = []; array_push(\$rows, new CachedOrderExample()); return \$rows; });\n", 'CachedOrderExample'],
    'objects added with +=' => [$closed, $head . "Cache::put('a', function (): array { \$rows = []; \$rows += [new CachedOrderExample()]; return \$rows; });\n", 'CachedOrderExample'],
    'several keys in one call' => [$closed, $head . "Cache::putMany(['a' => 1]);\n", 'write one key per call'],
]);

it('detects a cache that would hand back an incomplete object', function (array $config, string $source, string $reason) use ($guard): void {
    $violations = $guard($config)->inSource($source);

    expect($violations)->not->toBe([])
        ->and($violations[0])->toContain($reason);
})->with('cache writes and configs that lose or build objects');

dataset('cache writes of arrays and listed classes', [
    'arrays and scalars' => [$closed, $head . "Cache::put('a', ['x' => 1]);\nCache::remember('a', 60, fn (): array => []);\n"],
    'a listed class with everything it holds' => [['serializable_classes' => [CachedOrderExample::class, CachedStatusExample::class, CachedLineExample::class]], $head . "Cache::put('a', new CachedOrderExample());\n"],
    'a kept store that holds arrays' => [$closed, $head . "\$c = Cache::store('x');\n\$c->put('a', [1]);\n\$c->put(value: ['b' => 2], key: 'b');\n"],
    'another variable of the same name in another function' => [$closed, $head . "function a(): void { \$c = Cache::store('x'); }\nfunction b(\$c): void { \$c->put('a', new CachedOrderExample()); }\n"],
    'a variable that no longer holds the store' => [$closed, $head . "\$c = Cache::store('x');\n\$c = new \\ArrayObject();\n\$c->put('a', new CachedOrderExample());\n"],
    'a collection read from the cache' => [$closed, $head . "Cache::get('a')->put('b', new CachedOrderExample());\n"],
    'array_map that turns objects into scalars' => [$closed, $head . "Cache::put('a', array_map(fn (CachedOrderExample \$o): string => 'x', [new CachedOrderExample()]));\nCache::put('b', array_map(strval(...), [1]));\n"],
    'a closure that uses an object and returns its parts' => [$closed, $head . "Cache::remember('a', 1, function (): array { \$order = new CachedOrderExample(); \$lines = array_map(fn (): int => 1, [1]); return ['n' => 1, 'lines' => \$lines]; });\n"],
    'a typed array behind ??' => [$closed, $head . "/** @param list<string>|null \$rows */\nfunction a(?array \$rows): void { Cache::put('a', \$rows ?? []); }\n"],
    'a shape of scalars on a parameter' => [$closed, $head . "/** @param list<int> \$rows */\nfunction a(array \$rows): void { Cache::put('a', \$rows); }\n"],
    'a shape on a closure around a query' => [$closed, $head . "Cache::remember('a', 1, /** @return list<int> */ fn (): array => User::query()->pluck('id')->all());\n"],
    'a shape with keys and unions' => [$closed, $head . "Cache::remember('a', 1, /** @return array<string, array{id: int, name: ?string, kind: 'a'|'b', tags?: string[]}> */ function (): array { return load(); });\n"],
    'scalars built in place' => [$closed, $head . "Cache::put('a', function (int \$n): array { \$rows = ['n' => \$n]; \$rows[] = explode(',', 'a'); return array_values(\$rows); });\n"],
    'a method of another class with a shape' => [$closed, $head . ("Cache::put('a', \\" . CachedRowsExample::class . '::shaped());
')],
    'a count' => [$closed, $head . "Cache::put('a', \$user->count() + 1);\n"],
    'a source without a cache' => [$closed, $head . "\$collection->put('a', new CachedOrderExample());\n"],
]);

it('accepts arrays, scalars and listed classes', function (array $config, string $source) use ($guard): void {
    expect($guard($config)->inSource($source))->toBe([]);
})->with('cache writes of arrays and listed classes');

it('reads a tree under a dot directory and names the file relative to the root', function () use ($head, $closed): void {
    $root = SourceSandbox::create(['app/Warm.php' => $head . "Cache::put('a', \$value);\n"], prefix: '.checkout-');

    try {
        $violations = new CacheAllowlistGuard(new PhpFileInspector(), $root, 'app', $closed, ['App\\'])->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Warm.php:8: put()');
});

it('allows the cache of the application to hold only what it can read back', function (): void {
    $root = dirname(__DIR__, 2);
    $config = Narrow::map(require $root . '/config/cache.php');

    expect(new CacheAllowlistGuard(new PhpFileInspector(), $root, 'app', $config, ['App\\'])->violations())->toBe([]);
});
