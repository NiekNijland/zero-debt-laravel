<?php

declare(strict_types=1);

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\NodeFinder;
use Tests\Support\Architecture\ObjectClassReader;
use Tests\Support\Architecture\PhpSource;

uses()->group('arch');

$read = static function (string $body): ?array {
    $tree = PhpSource::resolved('<?php function a(B $b, $c) { ' . $body . ' }');
    $function = new NodeFinder()->findFirstInstanceOf($tree, FunctionLike::class);
    $call = new NodeFinder()->findFirst($tree, static fn (mixed $node): bool => $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'sink');
    throw_unless($function instanceof FunctionLike && $call instanceof MethodCall, RuntimeException::class, 'the source passes nothing to $sink');

    return ObjectClassReader::of($call->getArgs()[0]->value, $function);
};

it('names the class of the object an expression holds', function (string $body, ?array $classes) use ($read): void {
    expect($read($body))->toBe($classes);
})->with([
    'a new object' => ['$sink->take(new A());', ['A']],
    'fluent calls' => ['$sink->take((new A())->one()->two());', ['A']],
    'a clone' => ['$sink->take(clone $b);', ['B']],
    'a variable' => ['$x = new A(); $sink->take($x);', ['A']],
    'two assignments' => ['$x = new A(); $x = new C(); $sink->take($x);', ['A', 'C']],
    'a typed parameter' => ['$sink->take($b);', ['B']],
    'an untyped parameter' => ['$sink->take($c);', null],
    'a call' => ['$x = make(); $sink->take($x);', null],
]);
