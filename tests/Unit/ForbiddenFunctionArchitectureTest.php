<?php

declare(strict_types=1);

use Tests\Support\Architecture\ForbiddenFunctionGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

it('detects debug output, removed extensions and global state', function (string $source, string $construct): void {
    $violations = new ForbiddenFunctionGuard(new PhpFileInspector(), dirname(__DIR__, 2), ['app'])->inSource($source);

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toBe('3: ' . $construct . ' ' . ForbiddenFunctionGuard::DEBUG_MESSAGE)
        ->and($violations[0])->toContain('is debug output');
})->with([
    'dump' => ["<?php\nnamespace App;\ndump(\$order);\n", 'dump'],
    'var_dump fully qualified' => ["<?php\nnamespace App;\n\\var_dump(\$order);\n", 'var_dump'],
    'var_dump in capitals' => ["<?php\nnamespace App;\nVAR_DUMP(\$order);\n", 'var_dump'],
    'an aliased import' => ["<?php\nnamespace App;\nuse function var_dump as show; show(\$order);\n", 'var_dump'],
    'ray' => ["<?php\nnamespace Tests\\Unit;\nray(\$order);\n", 'ray'],
    'debug_backtrace' => ["<?php\nnamespace App;\n\$trace = debug_backtrace();\n", 'debug_backtrace'],
    'print_r that returns' => ["<?php\nnamespace App;\n\$text = print_r(\$order, true);\n", 'print_r'],
    'var_export' => ["<?php\nnamespace App;\nvar_export(\$order);\n", 'var_export'],
    'an xdebug function' => ["<?php\nnamespace App;\nxdebug_break();\n", 'xdebug_break'],
    'a mysql function' => ["<?php\nnamespace App;\nmysql_query(\$sql);\n", 'mysql_query'],
    'echo' => ["<?php\nnamespace App;\necho \$order;\n", 'echo'],
    'a short echo tag' => ["<?php\nnamespace App;\n?><?= \$order ?>\n", 'echo'],
    'print' => ["<?php\nnamespace App;\nprint \$order;\n", 'print'],
    'die' => ["<?php\nnamespace App;\ndie('stopped');\n", 'die'],
    'goto' => ["<?php\nnamespace App;\ngoto end;\nend:\n", 'goto'],
    'global' => ["<?php\nnamespace App;\nfunction f(): void { global \$order; }\n", 'global'],
]);

it('detects weak hashes, guessable randomness, processes, eval and the functions that write variables', function (string $source, string $construct): void {
    $violations = new ForbiddenFunctionGuard(new PhpFileInspector(), dirname(__DIR__, 2), ['app'])->inSource($source);

    expect($violations)->toBe(['3: ' . $construct . ' ' . ForbiddenFunctionGuard::UNSAFE_MESSAGE])
        ->and($violations[0])->toContain('is weak or unsafe');
})->with([
    'md5' => ["<?php\nnamespace App;\n\$key = md5(\$order);\n", 'md5'],
    'sha1 fully qualified' => ["<?php\nnamespace App;\n\$key = \\sha1(\$order);\n", 'sha1'],
    'uniqid' => ["<?php\nnamespace App;\n\$id = uniqid();\n", 'uniqid'],
    'mt_rand' => ["<?php\nnamespace App;\n\$pick = mt_rand(1, 6);\n", 'mt_rand'],
    'shuffle' => ["<?php\nnamespace App;\nshuffle(\$orders);\n", 'shuffle'],
    'shell_exec' => ["<?php\nnamespace App;\nshell_exec(\$command);\n", 'shell_exec'],
    'eval' => ["<?php\nnamespace App;\neval(\$code);\n", 'eval'],
    'unserialize' => ["<?php\nnamespace App;\n\$order = unserialize(\$payload);\n", 'unserialize'],
    'extract' => ["<?php\nnamespace App;\nextract(\$order);\n", 'extract'],
    'assert' => ["<?php\nnamespace App;\nassert(\$order !== null);\n", 'assert'],
]);

it('accepts methods, namespaced functions, imported functions of a package and the words in text', function (): void {
    $source = <<<'PHP'
        <?php
        namespace App;
        use function Orders\Support\dump as show;
        final class Exporter
        {
            public function handle(): string
            {
                $this->dump();
                Debug::dump($this->order);
                Support\dump($this->order);
                namespace\dump($this->order);
                show($this->order);
                $this->line('dump print goto global echo md5 eval die');
                $hash = hash('xxh128', $this->order);
                $random = random_int(1, 6);

                return $this->print($hash . $random);
            }
        }
        PHP;

    expect(new ForbiddenFunctionGuard(new PhpFileInspector(), dirname(__DIR__, 2), ['app'])->inSource($source))->toBe([]);
});

it('reads a tree under a dot directory, names the file relative to the root and fails on a folder that does not exist', function (): void {
    $root = SourceSandbox::create(['app/Dumps.php' => "<?php\n\ndump(1);\n", 'app/Clean.php' => "<?php\n"], prefix: '.checkout-');

    try {
        $violations = new ForbiddenFunctionGuard(new PhpFileInspector(), $root, ['app'])->violations();
        $missing = fn (): array => new ForbiddenFunctionGuard(new PhpFileInspector(), $root, ['src'])->violations();

        expect($missing)->toThrow(InvalidArgumentException::class, 'does not exist');
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toBe(['app/Dumps.php:3: dump ' . ForbiddenFunctionGuard::DEBUG_MESSAGE]);
});

it('keeps debug output and unsafe functions out of every folder composer autoloads', function (): void {
    $root = dirname(__DIR__, 2);
    $composer = Narrow::map(json_decode((string) file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR));
    $trees = array_map(
        static fn (string $folder): string => mb_rtrim($folder, '/'),
        array_values([...Narrow::stringMap(Narrow::map($composer['autoload'] ?? [])['psr-4'] ?? []), ...Narrow::stringMap(Narrow::map($composer['autoload-dev'] ?? [])['psr-4'] ?? [])]),
    );

    expect($trees)->toContain('app', 'tests')
        ->and(new ForbiddenFunctionGuard(new PhpFileInspector(), $root, $trees, ['tests/Support/Architecture/QueuePayloadGuard.php'])->violations())->toBe([]);
});

it('allows unserialize in the file that restores payloads, and no other forbidden call there', function (): void {
    $root = SourceSandbox::create([
        'app/Restores.php' => "<?php\n\$a = unserialize(\$b);\ndump(\$a);\n",
        'app/Other.php' => "<?php\n\$a = unserialize(\$b);\n",
    ]);

    try {
        $violations = new ForbiddenFunctionGuard(new PhpFileInspector(), $root, ['app'], ['app/Restores.php'])->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    sort($violations);

    expect($violations)->toHaveCount(2)
        ->and($violations[0])->toStartWith('app/Other.php:2: unserialize')
        ->and($violations[1])->toStartWith('app/Restores.php:3: dump');
});
