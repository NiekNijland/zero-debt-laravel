<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Session;
use Tests\Support\Architecture\CacheWriteReader;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Cache;\nuse Illuminate\\Contracts\\Cache\\Repository;\n";

it('finds a write through the facade, a store of it, the helper and an injected repository', function (string $source, string $method) use ($head): void {
    $writes = CacheWriteReader::writes($head . $source);

    expect($writes)->toHaveCount(1)
        ->and($writes[0]['method'])->toBe($method)
        ->and($writes[0]['line'])->toBe(5);
})->with([
    'the facade' => ["Cache::put('a', 1);\n", 'put'],
    'the global alias' => ["\\Cache::forever('a', 1);\n", 'forever'],
    'a store of the facade' => ["Cache::store('array')->add('a', 1);\n", 'add'],
    'tags of the facade' => ["Cache::tags(['x'])->remember('a', 60, fn (): int => 1);\n", 'remember'],
    'the helper' => ["cache()->put('a', 1);\n", 'put'],
    'the array form of the helper' => ["cache(['a' => 1], 60);\n", 'putMany'],
    'several keys' => ["Cache::putMany(['a' => 1]);\n", 'putMany'],
    'an injected repository' => ["final class A { public function __construct(private Repository \$cache) {} public function a(): void { \$this->cache->rememberForever('a', fn (): int => 1); } }\n", 'rememberForever'],
    'a typed parameter' => ["function a(Repository \$cache): void { \$cache->flexible('a', [1, 2], fn (): int => 1); }\n", 'flexible'],
]);

it('takes no read and no method of the same name on something else', function (string $source) use ($head): void {
    expect(CacheWriteReader::writes($head . $source))->toBe([]);
})->with([
    'a read' => ["Cache::get('a');\n"],
    'a set of another object' => ["\$collection->put('a', 1);\n"],
    'another facade' => [Session::class . '::put(\'a\', 1);
'],
    'the plain helper read' => ["cache('a');\n"],
]);
