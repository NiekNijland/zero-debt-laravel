<?php

declare(strict_types=1);

use Tests\Support\Architecture\EnvExampleGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$violations = static function (array $files): array {
    $root = SourceSandbox::create(['config/.gitkeep' => '', '.env.example' => '', ...array_map(Narrow::string(...), Narrow::map($files))], prefix: '.checkout-');

    try {
        return new EnvExampleGuard(new PhpFileInspector(), $root, '.env.example', ['config'], array_keys(array_intersect_key(['compose.yaml' => 1], $files)))->violations();
    } finally {
        SourceSandbox::remove($root);
    }
};

dataset('examples and config that disagree', [
    'a key the example misses' => [['config/a.php' => "<?php\nreturn [env('APP_NAME')];\n"], 'config/a.php:2: APP_NAME is read and .env.example does not name it'],
    'a key nothing reads' => [['.env.example' => "OLD_KEY=1\n"], '.env.example: OLD_KEY is read by nothing'],
    'a commented key nothing reads' => [['.env.example' => "# OLD_KEY=1\n"], 'OLD_KEY is read by nothing'],
    'a key that is not a literal' => [['config/a.php' => "<?php\nreturn [env(\$name)];\n"], 'not a literal'],
    'a key in the second argument only' => [['config/a.php' => "<?php\nreturn [env('A', env('B'))];\n", '.env.example' => "A=1\n"], 'B is read'],
]);

it('detects an example that drifts from the config', function (array $files, string $reason) use ($violations): void {
    expect(implode("\n", $violations($files)))->toContain($reason);
})->with('examples and config that disagree');

it('accepts both directions met, a commented key, and a key another reader takes', function () use ($violations): void {
    expect($violations([
        'config/a.php' => "<?php\nreturn [env('APP_NAME'), env('DB_URL'), getenv('NOT_THE_HELPER')];\n",
        '.env.example' => "APP_NAME=x\n# DB_URL=\nDB_PORT=5432\n",
        'compose.yaml' => "ports:\n  - \"\${DB_PORT:-5432}:5432\"\n",
    ]))->toBe([]);
});

it('keeps the committed example and the config in step', function (): void {
    expect(new EnvExampleGuard(new PhpFileInspector(), dirname(__DIR__, 2), '.env.example', ['config'], ['compose.yaml', 'vendor/laravel/framework/config/hashing.php'])->violations())->toBe([]);
});
