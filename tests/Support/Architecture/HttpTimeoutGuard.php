<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Closure;
use GuzzleHttp\Client;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;

final readonly class HttpTimeoutGuard
{
    private const array FACADES = [Http::class, 'Http'];

    private const array CLIENTS = [PendingRequest::class, Factory::class];

    private const string GUZZLE = Client::class;

    private const string POOL = Pool::class;

    private const array OPTIONS = ['timeout' => 'timeout', 'connecttimeout' => 'connect_timeout'];

    private const array NO_REQUEST = [
        'fake', 'fakesequence', 'preventstrayrequests', 'preventingstrayrequests', 'allowstrayrequests', 'recorded', 'response', 'sequence', 'macro',
        'pool', 'batch', 'globalmiddleware', 'globalrequestmiddleware', 'globalresponsemiddleware', 'globaloptions', 'failedconnection', 'failedrequest',
        'record', 'stuburl', 'flushmacros', 'hasmacro',
    ];

    private const array SENDS = ['get', 'post', 'put', 'patch', 'delete', 'head', 'send', 'query'];

    private const string MESSAGE = ' without both connectTimeout() and timeout() with a number above 0: state how long this system may take, the default of 10 and 30 seconds is no decision';

    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $sources = [];

        foreach ($this->inspector->phpFiles($this->root . '/' . $this->source) as $file) {
            $sources[mb_substr($file, mb_strlen($this->root) + 1)] = (string) file_get_contents($file);
        }

        return $this->check($sources);
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        return $this->check(['' => $source]);
    }

    /**
     * @param array<Node> $calls a chain, the last call first
     */
    private function states(array $calls): bool
    {
        $limits = $this->stated($calls);

        return ($limits['timeout'] ?? false) && ($limits['connect_timeout'] ?? false);
    }

    /**
     * @param array<Node> $calls a chain, the last call first
     * @return array<string, bool> per limit that the chain sets, whether its last call limits
     */
    private function stated(array $calls): array
    {
        $limits = [];

        foreach (array_reverse($calls) as $call) {
            if (! ($call instanceof MethodCall || $call instanceof NullsafeMethodCall || $call instanceof StaticCall) || ! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
                continue;
            }

            $method = $call->name->toLowerString();
            $argument = $call->getArgs()[0]->value ?? null;

            if (isset(self::OPTIONS[$method]) && $argument instanceof Expr) {
                $limits[self::OPTIONS[$method]] = $this->limits($argument);
            }

            if ($method === 'withoptions' && $argument instanceof Array_) {
                $limits = [...$limits, ...$this->optionLimits($argument)];
            }
        }

        return $limits;
    }

    /**
     * @return array<string, bool> per limit that the options set, whether it limits
     */
    private function optionLimits(Array_ $options): array
    {
        $limits = [];

        foreach ($options->items as $item) {
            if ($item->key instanceof String_ && in_array($item->key->value, self::OPTIONS, true)) {
                $limits[$item->key->value] = $this->limits($item->value);
            }
        }

        return $limits;
    }

    private function limits(Expr $seconds): bool
    {
        return match (true) {
            $seconds instanceof Int_, $seconds instanceof Float_ => $seconds->value > 0,
            $seconds instanceof String_ => (float) $seconds->value > 0,
            $seconds instanceof ConstFetch => ! in_array($seconds->name->toLowerString(), ['null', 'false'], true),
            $seconds instanceof UnaryMinus => ! $seconds->expr instanceof Int_ && ! $seconds->expr instanceof Float_,
            default => true,
        };
    }

    private function isFacadeCall(StaticCall $call, string $method): bool
    {
        return $call->class instanceof Name && in_array($call->class->toString(), self::FACADES, true)
            && $call->name instanceof Identifier && $call->name->toLowerString() === $method;
    }

    /**
     * @param array<string, string> $sources
     * @return list<string>
     */
    private function check(array $sources): array
    {
        $trees = array_map(PhpSource::resolved(...), $sources);
        $macros = [];

        foreach ($trees as $tree) {
            foreach (new NodeFinder()->findInstanceOf($tree, StaticCall::class) as $call) {
                if ($this->isFacadeCall($call, 'macro')) {
                    $name = $call->getArgs()[0]->value ?? null;

                    if ($name instanceof String_) {
                        $macros[] = mb_strtolower($name->value);
                    }
                }
            }
        }

        $violations = [];

        foreach ($trees as $path => $tree) {
            $prefix = $path === '' ? '' : $path . ':';

            foreach ($this->inTree($tree, $macros) as [$line, $what]) {
                $violations[] = $prefix . $line . ': ' . $what . self::MESSAGE;
            }
        }

        return $violations;
    }

    /**
     * @param array<Node> $tree
     * @param list<string> $macros
     * @return list<array{int, string}>
     */
    private function inTree(array $tree, array $macros): array
    {
        $finder = new NodeFinder();
        $receivers = TypedReceivers::in($tree, [...self::CLIENTS, self::POOL]);
        $found = [];
        $inner = [];

        foreach ($finder->find($tree, static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof NullsafeMethodCall) as $call) {
            if (($call instanceof MethodCall || $call instanceof NullsafeMethodCall) && ($call->var instanceof MethodCall || $call->var instanceof NullsafeMethodCall || $call->var instanceof StaticCall)) {
                $inner[spl_object_id($call->var)] = true;
            }
        }

        foreach ($finder->find($tree, static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall) as $call) {
            if (! ($call instanceof MethodCall || $call instanceof NullsafeMethodCall || $call instanceof StaticCall) || isset($inner[spl_object_id($call)])) {
                continue;
            }

            if ($call instanceof StaticCall && $this->isFacadeCall($call, 'macro')) {
                $closure = $call->getArgs()[1]->value ?? null;

                if ($closure !== null && ! $this->states($finder->findInstanceOf($closure, MethodCall::class))) {
                    $found[] = [$call->getStartLine(), 'a macro'];
                }

                continue;
            }

            if ($this->isUnbounded($call, $receivers, $macros)) {
                $found[] = [$call->getStartLine(), 'a request'];
            }
        }

        foreach ($finder->findInstanceOf($tree, New_::class) as $new) {
            if (! $new->class instanceof Name || $new->class->toString() !== self::GUZZLE) {
                continue;
            }

            $options = $new->getArgs()[0]->value ?? null;
            $limits = $options instanceof Array_ ? $this->optionLimits($options) : [];

            if (! ($limits['timeout'] ?? false) || ! ($limits['connect_timeout'] ?? false)) {
                $found[] = [$new->getStartLine(), 'a Guzzle client'];
            }
        }

        $found = [...$found, ...$this->removedLimits($tree, $found)];
        sort($found);

        return $found;
    }

    /**
     * @param array<Node> $tree
     * @param list<array{int, string}> $reported
     * @return list<array{int, string}>
     */
    private function removedLimits(array $tree, array $reported): array
    {
        $finder = new NodeFinder();
        $methods = array_map(
            static fn (ClassMethod $method): string => $method->name->toLowerString(),
            array_values(array_filter($finder->findInstanceOf($tree, ClassMethod::class), static fn (ClassMethod $method): bool => TypedReceivers::typeHolds($method->returnType, self::CLIENTS))),
        );
        $yields = function (Expr $value, Closure $holds) use ($methods): bool {
            while (true) {
                if ($holds($value) || ($value instanceof MethodCall && $value->var instanceof Variable && $value->var->name === 'this' && $value->name instanceof Identifier && in_array($value->name->toLowerString(), $methods, true))) {
                    return true;
                }

                if (! $value instanceof MethodCall && ! $value instanceof NullsafeMethodCall) {
                    break;
                }

                $value = $value->var;
            }

            return ($value instanceof New_ && $value->class instanceof Name && $value->class->toString() === PendingRequest::class)
                || ($value instanceof StaticCall && $value->class instanceof Name && in_array($value->class->toString(), self::FACADES, true)
                    && $value->name instanceof Identifier && ! in_array($value->name->toLowerString(), self::NO_REQUEST, true));
        };
        $receivers = TypedReceivers::in($tree, self::CLIENTS, [], $yields);
        $found = [];
        $inner = [];

        foreach ($finder->find($tree, static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof NullsafeMethodCall) as $call) {
            if (! $call instanceof MethodCall && ! $call instanceof NullsafeMethodCall) {
                continue;
            }

            $inner[spl_object_id($call->var)] = true;
        }

        foreach ($finder->find($tree, static fn (Node $node): bool => $node instanceof MethodCall || $node instanceof NullsafeMethodCall) as $call) {
            if (! $call instanceof MethodCall && ! $call instanceof NullsafeMethodCall || isset($inner[spl_object_id($call)]) || in_array($call->getStartLine(), array_column($reported, 0), true)) {
                continue;
            }

            $chain = [];
            $node = $call;

            while ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
                $chain[] = $node;
                $node = $node->var;
            }

            if ($yields($call, $receivers->holds(...)) && in_array(false, $this->stated($chain), true)) {
                $found[] = [$call->getStartLine(), 'a limit is removed from a client, which leaves a request'];
            }
        }

        return $found;
    }

    /**
     * @param list<string> $macros
     */
    private function isUnbounded(MethodCall|NullsafeMethodCall|StaticCall $call, TypedReceivers $receivers, array $macros): bool
    {
        $chain = [];
        $node = $call;
        $typed = false;

        while ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            $chain[] = $node;
            $typed = $typed || $receivers->holds($node->var);
            $node = $node->var;
        }

        $facade = $node instanceof StaticCall && $node->class instanceof Name && in_array($node->class->toString(), self::FACADES, true);
        $built = $node instanceof New_ && $node->class instanceof Name && $node->class->toString() === PendingRequest::class;

        if ($facade) {
            $chain[] = $node;
        }

        if (! $facade && ! $typed && ! $built) {
            return false;
        }

        $names = array_map(static fn (MethodCall|NullsafeMethodCall|StaticCall $link): string => $link->name instanceof Identifier ? $link->name->toLowerString() : '', $chain);
        $first = $names === [] ? '' : $names[array_key_last($names)];

        if (($facade && (in_array($first, self::NO_REQUEST, true) || str_starts_with($first, 'assert'))) || array_intersect($names, $macros) !== []) {
            return false;
        }

        $sends = array_intersect($names, self::SENDS) !== [];

        return ($facade || $sends) && ! $this->states($chain);
    }
}
