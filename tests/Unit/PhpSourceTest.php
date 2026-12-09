<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Support\Architecture\PhpSource;
use Tests\Support\Architecture\TemporarySource;

uses()->group('arch');

it('reads the statements of a file with every name resolved', function (): void {
    $statements = TemporarySource::with("<?php\nnamespace App;\nuse Illuminate\\Support\\Str as S;\nfinal class A extends \\Base implements S {}\n", PhpSource::statements(...));
    $namespace = $statements[0];

    expect($namespace)->toBeInstanceOf(Namespace_::class);

    $class = $namespace instanceof Namespace_ ? $namespace->stmts[1] : null;

    expect($class)->toBeInstanceOf(Class_::class)
        ->and($class instanceof Class_ ? $class->namespacedName?->toString() : null)->toBe('App\A')
        ->and($class instanceof Class_ ? $class->extends?->toString() : null)->toBe('Base')
        ->and($class instanceof Class_ ? $class->implements[0]->toString() : null)->toBe(Str::class);
});

it('reads an empty file as no statements', function (): void {
    expect(TemporarySource::with('', PhpSource::statements(...)))->toBe([]);
});

it('fails on a file that does not exist, so a renamed file is not read as an empty tree', function (): void {
    expect(fn (): array => PhpSource::statements(dirname(__DIR__, 2) . '/tests/Support/Architecture/Renamed.php'))->toThrow(RuntimeException::class, 'does not exist');
});

it('parses a source once and serves the same tree to every guard that reads it', function (): void {
    $source = "<?php\nnamespace App;\nfinal class Shared {}\n";

    expect(PhpSource::parse($source))->toBe(PhpSource::parse($source))
        ->and(PhpSource::resolved($source))->toBe(PhpSource::resolved($source))
        ->and(PhpSource::resolved($source, preserveOriginal: true))->toBe(PhpSource::resolved($source, preserveOriginal: true))
        ->and(PhpSource::resolved($source))->not->toBe(PhpSource::resolved($source, preserveOriginal: true))
        ->and(TemporarySource::with($source, PhpSource::statements(...)))->toBe(PhpSource::resolved($source));
});

it('keeps the names as written in the parsed tree when the same source is also resolved', function (): void {
    $source = "<?php\nnamespace App;\nfinal class Written extends Base {}\n";
    $resolved = PhpSource::resolved($source)[0];
    $parsed = PhpSource::parse($source)[0];

    $resolvedClass = $resolved instanceof Namespace_ ? $resolved->stmts[0] : null;
    $parsedClass = $parsed instanceof Namespace_ ? $parsed->stmts[0] : null;

    expect($resolvedClass instanceof Class_ ? $resolvedClass->extends?->toString() : null)->toBe('App\Base')
        ->and($parsedClass instanceof Class_ ? $parsedClass->extends?->toString() : null)->toBe('Base');
});

it('gives a guard that changes a tree a copy no other guard reads', function (): void {
    $source = "<?php\nnamespace App;\nfinal class Copied {}\n";
    $fresh = PhpSource::fresh($source);
    $fresh[0]->setAttribute('changed', true);

    expect($fresh)->not->toBe(PhpSource::parse($source))
        ->and(PhpSource::parse($source)[0]->getAttribute('changed'))->toBeNull();
});

it('finds a word in a source in any case, and only a word it names', function (): void {
    expect(PhpSource::mentions("<?php\nuse ReflectionProperty as Reader;\n", ['reflection', 'bind']))->toBeTrue()
        ->and(PhpSource::mentions("<?php\n\$closure->BINDTO(\$job);\n", ['bind']))->toBeTrue()
        ->and(PhpSource::mentions("<?php\nfinal class Order {}\n", ['Reflection', 'bind']))->toBeFalse();
});
