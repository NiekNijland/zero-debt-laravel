<?php

declare(strict_types=1);

use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Support\Architecture\FunctionBodyReader;
use Tests\Support\Architecture\PhpSource;

uses()->group('arch');

$function = static function (string $source): FunctionLike {
    $found = new NodeFinder()->findFirstInstanceOf(PhpSource::resolved('<?php ' . $source), FunctionLike::class);
    throw_unless($found instanceof FunctionLike, RuntimeException::class, 'the source holds no function');

    return $found;
};
$printed = static fn (array $expressions): array => array_map(
    static fn (mixed $expression): string => $expression instanceof Expr ? new Standard()->prettyPrintExpr($expression) : '',
    $expressions,
);

it('reads what a function returns, and nothing of the functions inside it', function () use ($function, $printed): void {
    expect($printed(FunctionBodyReader::returned($function('function a() { if (true) { return 1; } $b = function () { return 2; }; return; }'))))->toBe(['1'])
        ->and($printed(FunctionBodyReader::returned($function('$a = fn () => 3;'))))->toBe(['3']);
});

it('reads what is put into a variable, an element of it or a loop over it', function () use ($function, $printed): void {
    $source = 'function a() { $rows = []; $rows[1][] = 2; $other = 3; foreach ($list as $rows) {} $c = function () { $rows = 4; }; }';

    expect($printed(FunctionBodyReader::assigned($function($source), 'rows')))->toBe(['[]', '2', '$list']);
});
