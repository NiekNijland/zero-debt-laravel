<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

final class FunctionBodyReader
{
    /**
     * @param array<Node> $statements
     * @return list<array{Node, FunctionLike|null}> every node with the function it is written in
     */
    public static function scoped(array $statements): array
    {
        $visitor = new class() extends NodeVisitorAbstract
        {
            /** @var list<array{Node, FunctionLike|null}> */
            public array $found = [];

            /** @var list<FunctionLike> */
            private array $functions = [];

            #[Override]
            public function enterNode(Node $node): null
            {
                $function = end($this->functions);
                $this->found[] = [$node, $function === false ? null : $function];

                if ($node instanceof FunctionLike) {
                    $this->functions[] = $node;
                }

                return null;
            }

            #[Override]
            public function leaveNode(Node $node): null
            {
                if ($node instanceof FunctionLike) {
                    array_pop($this->functions);
                }

                return null;
            }
        };
        new NodeTraverser($visitor)->traverse($statements);

        return $visitor->found;
    }

    /**
     * @return list<Expr> what the function itself returns, nothing of a function written inside it
     */
    public static function returned(FunctionLike $function): array
    {
        if ($function instanceof ArrowFunction) {
            return [$function->expr];
        }

        return array_values(array_filter(array_map(static fn (Return_ $return): ?Expr => $return->expr, self::inBody($function, Return_::class))));
    }

    /**
     * @return list<Expr> what the function puts into the variable or into an element of it
     */
    public static function assigned(FunctionLike $function, string $variable): array
    {
        $values = [];

        foreach (self::inBody($function, FuncCall::class) as $call) {
            $name = $call->name instanceof Name ? $call->name->toLowerString() : '';
            $arguments = $call->isFirstClassCallable() ? [] : $call->getArgs();
            $first = $arguments[0]->value ?? null;

            if (in_array($name, ['array_push', 'array_unshift'], true) && $first instanceof Variable && $first->name === $variable) {
                array_push($values, ...array_map(static fn (Arg $argument): Expr => $argument->value, array_slice(array_values($arguments), 1)));
            }
        }

        foreach ([...self::inBody($function, Assign::class), ...self::inBody($function, AssignOp::class), ...self::inBody($function, AssignRef::class)] as $assign) {
            $target = $assign->var;

            while ($target instanceof ArrayDimFetch) {
                $target = $target->var;
            }

            if ($target instanceof Variable && $target->name === $variable) {
                $values[] = $assign->expr;
            }
        }

        foreach (self::inBody($function, Foreach_::class) as $loop) {
            if ($loop->valueVar instanceof Variable && $loop->valueVar->name === $variable) {
                $values[] = $loop->expr;
            }
        }

        return $values;
    }

    /**
     * @template TNode of Node
     *
     * @param class-string<TNode> $type
     * @return list<TNode> the nodes of the function itself, none of a function written inside it
     */
    private static function inBody(FunctionLike $function, string $type): array
    {
        $visitor = new class() extends NodeVisitorAbstract
        {
            /** @var list<Node> */
            public array $found = [];

            #[Override]
            public function enterNode(Node $node): ?int
            {
                $this->found[] = $node;

                return $node instanceof FunctionLike || $node instanceof ClassLike ? NodeVisitor::DONT_TRAVERSE_CHILDREN : null;
            }
        };
        new NodeTraverser($visitor)->traverse($function->getStmts() ?? []);

        return array_values(array_filter($visitor->found, static fn (Node $node): bool => $node instanceof $type));
    }
}
