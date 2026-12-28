<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Psr\SimpleCache\CacheInterface;

/**
 * @phpstan-type Write array{line: int, method: string, key: Expr|null, value: Expr|null, class: ClassLike|null, function: FunctionLike|null, names: array{imports: array<string, string>, namespace: string}}
 */
final readonly class CacheWriteReader
{
    private const array FACADES = [Cache::class, 'Cache'];

    private const array REPOSITORIES = [
        Repository::class, \Illuminate\Cache\Repository::class, Factory::class, CacheManager::class, CacheInterface::class,
    ];

    private const array VALUE_ARGUMENT = [
        'put' => [1, 'value'], 'add' => [1, 'value'], 'forever' => [1, 'value'], 'set' => [1, 'value'],
        'remember' => [2, 'callback'], 'rememberforever' => [1, 'callback'], 'sear' => [1, 'callback'], 'flexible' => [2, 'callback'],
    ];

    private const array SAME_CACHE = ['store', 'driver', 'tags', 'memo', 'repository', 'getstore'];

    private const array SEVERAL = ['putmany', 'setmultiple'];

    /**
     * @return list<Write>
     */
    public static function writes(string $source): array
    {
        $statements = PhpSource::resolved($source);
        $receivers = TypedReceivers::in($statements, self::REPOSITORIES, ['cache', 'cache.store'], self::isStore(...));
        $writes = [];

        foreach (self::scoped($statements) as [$node, $class, $function]) {
            $several = $node instanceof FuncCall && $node->name instanceof Name && $node->name->toLowerString() === 'cache' && ($node->getArgs()[0]->value ?? null) instanceof Array_;

            if ($several) {
                $writes[] = self::several($node->getStartLine(), $class, $function);
            }

            if (! ($node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall) || ! $node->name instanceof Identifier) {
                continue;
            }

            $method = $node->name->toLowerString();

            if (! isset(self::VALUE_ARGUMENT[$method]) && ! in_array($method, self::SEVERAL, true)) {
                continue;
            }

            if (! self::isCache($node, $receivers)) {
                continue;
            }

            if (in_array($method, self::SEVERAL, true)) {
                $writes[] = self::several($node->getStartLine(), $class, $function);

                continue;
            }

            [$position, $name] = self::VALUE_ARGUMENT[$method];
            $writes[] = [
                'line' => $node->name->getStartLine(), 'method' => $node->name->toString(), 'key' => self::argument($node, 0, 'key'),
                'value' => self::argument($node, $position, $name), 'class' => $class, 'function' => $function,
            ];
        }

        $namespace = new NodeFinder()->findFirstInstanceOf($statements, Namespace_::class);
        $names = ['imports' => DeclaredPropertyReader::imports($statements), 'namespace' => (string) $namespace?->name?->toString()];

        return array_map(static fn (array $write): array => [...$write, 'names' => $names], $writes);
    }

    /**
     * @return array{line: int, method: string, key: null, value: null, class: ClassLike|null, function: FunctionLike|null}
     */
    private static function several(int $line, ?ClassLike $class, ?FunctionLike $function): array
    {
        return ['line' => $line, 'method' => 'putMany', 'key' => null, 'value' => null, 'class' => $class, 'function' => $function];
    }

    private static function argument(StaticCall|MethodCall|NullsafeMethodCall $call, int $position, string $name): ?Expr
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        $arguments = $call->getArgs();
        $named = array_find($arguments, static fn (Arg $argument): bool => $argument->name?->toString() === $name);
        $positional = ($arguments[$position] ?? null)?->name === null ? $arguments[$position] ?? null : null;

        $argument = $named ?? $positional;
        $doc = $argument?->getDocComment();

        if ($doc !== null && $argument->value->getDocComment() === null) {
            $argument->value->setDocComment($doc);
        }

        return $argument?->value;
    }

    private static function isCache(StaticCall|MethodCall|NullsafeMethodCall $call, TypedReceivers $receivers): bool
    {
        return $call instanceof StaticCall ? self::isFacade($call) : self::isStore($call->var, $receivers->holds(...));
    }

    private static function isFacade(StaticCall $call): bool
    {
        return $call->class instanceof Name && in_array($call->class->toString(), self::FACADES, true);
    }

    /**
     * @param Closure(Expr): bool $holds
     */
    private static function isStore(Expr $expression, Closure $holds): bool
    {
        if ($holds($expression)) {
            return true;
        }

        $same = ($expression instanceof StaticCall || $expression instanceof MethodCall || $expression instanceof NullsafeMethodCall)
            && $expression->name instanceof Identifier && in_array($expression->name->toLowerString(), self::SAME_CACHE, true);

        return match (true) {
            $expression instanceof FuncCall => $expression->name instanceof Name && $expression->name->toLowerString() === 'cache' && $expression->getArgs() === [],
            $expression instanceof StaticCall => $same && self::isFacade($expression),
            $expression instanceof MethodCall, $expression instanceof NullsafeMethodCall => $same && self::isStore($expression->var, $holds),
            default => false,
        };
    }

    /**
     * @param array<Node> $statements
     * @return list<array{Node, ClassLike|null, FunctionLike|null}>
     */
    private static function scoped(array $statements): array
    {
        $visitor = new class() extends NodeVisitorAbstract
        {
            /** @var list<array{Node, ClassLike|null, FunctionLike|null}> */
            public array $found = [];

            /** @var list<ClassLike> */
            private array $classes = [];

            /** @var list<FunctionLike> */
            private array $functions = [];

            #[Override]
            public function enterNode(Node $node): null
            {
                if ($node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof FuncCall) {
                    $class = end($this->classes);
                    $function = end($this->functions);
                    $this->found[] = [$node, $class === false ? null : $class, $function === false ? null : $function];
                }

                if ($node instanceof ClassLike) {
                    $this->classes[] = $node;
                }

                if ($node instanceof FunctionLike) {
                    $this->functions[] = $node;
                }

                return null;
            }

            #[Override]
            public function leaveNode(Node $node): null
            {
                if ($node instanceof ClassLike) {
                    array_pop($this->classes);
                }

                if ($node instanceof FunctionLike) {
                    array_pop($this->functions);
                }

                return null;
            }
        };

        new NodeTraverser($visitor)->traverse($statements);

        return $visitor->found;
    }
}
