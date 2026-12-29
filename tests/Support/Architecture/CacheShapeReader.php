<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\Cast\Array_ as Array_Cast;
use PhpParser\Node\Expr\Cast\Object_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Empty_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use ReflectionEnum;
use stdClass;

/**
 * @phpstan-type Found array{classes: list<string>, unknown: list<string>}
 *
 * @phpstan-import-type Names from DocTypeReader
 *
 * @phpstan-type Scope array{class: ClassLike|null, function: FunctionLike|null, names: Names, seen: list<string>}
 */
final readonly class CacheShapeReader
{
    private const array PASSES_ON = [
        'array_values' => [0, 1], 'array_filter' => [0, 1], 'array_reverse' => [0, 1], 'array_slice' => [0, 1], 'array_unique' => [0, 1],
        'array_merge' => [0, null], 'array_merge_recursive' => [0, null], 'array_replace' => [0, null], 'array_replace_recursive' => [0, null],
        'array_combine' => [1, 1], 'array_fill_keys' => [1, 1], 'array_fill' => [2, 1], 'array_pad' => [0, 1], 'iterator_to_array' => [0, 1],
    ];

    private const array SCALAR_ARRAYS = ['explode', 'str_split', 'mb_str_split', 'range', 'array_keys', 'preg_split', 'str_getcsv', 'array_count_values', 'array_flip'];

    private DeclaredTypeReader $types;

    private ReflectedShapeReader $reflections;

    /**
     * @param list<string> $projectNamespaces the namespace prefixes whose classes are read property by property
     */
    public function __construct(array $projectNamespaces)
    {
        $this->types = new DeclaredTypeReader($projectNamespaces);
        $this->reflections = new ReflectedShapeReader($this->types);
    }

    /**
     * @return Found the classes the properties of a project class declare, one level deep
     */
    public function nested(string $class): array
    {
        return $this->types->nested($class);
    }

    public function isProject(string $class): bool
    {
        return $this->types->isProject($class);
    }

    /**
     * @param Names $names how the source of the value imports its names
     * @return Found the classes the value can hold, and what nothing proves about it
     */
    public function of(?Expr $value, ?ClassLike $class, ?FunctionLike $function, array $names = ['imports' => [], 'namespace' => '']): array
    {
        return $this->value($value, ['class' => $class, 'function' => $function, 'names' => $names, 'seen' => []]);
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function value(?Expr $value, array $scope): array
    {
        return match (true) {
            ! $value instanceof Expr => $this->types->unknown('a value that is not written at the call'),
            $value instanceof Object_ => $this->types->classes(stdClass::class),
            $value instanceof Array_Cast => $this->types->unknown('an (array) cast, which keeps the objects inside'),
            $value instanceof Coalesce => $this->values([$value->left, $value->right], $scope),
            $value instanceof Plus => $this->isNumber($value->left) || $this->isNumber($value->right) ? $this->types->none() : $this->values([$value->left, $value->right], $scope),
            $value instanceof Scalar, $value instanceof ConstFetch, $value instanceof BinaryOp,
            $value instanceof Cast, $value instanceof BooleanNot, $value instanceof UnaryMinus,
            $value instanceof PreInc, $value instanceof PostInc, $value instanceof PreDec, $value instanceof PostDec,
            $value instanceof Isset_, $value instanceof Empty_, $value instanceof Instanceof_ => $this->types->none(),
            $value instanceof Array_ => $this->values(array_map(static fn (ArrayItem $item): Expr => $item->value, array_values($value->items)), $scope),
            $value instanceof New_ => $value->class instanceof Name ? $this->types->classes($this->types->resolve($value->class, $scope['class'])) : $this->types->unknown('a new object of a class the source does not name'),
            $value instanceof ClassConstFetch => $this->constant($value, $scope),
            $value instanceof Closure, $value instanceof ArrowFunction => $this->closure($value, $scope),
            $value instanceof Ternary => $this->values([$value->if ?? $value->cond, $value->else], $scope),
            $value instanceof Match_ => $this->values(array_map(static fn (MatchArm $arm): Expr => $arm->body, array_values($value->arms)), $scope),
            $value instanceof StaticCall => $this->staticCall($value, $scope),
            $value instanceof MethodCall => $this->methodCall($value, $scope),
            $value instanceof FuncCall => $this->functionCall($value, $scope),
            $value instanceof Variable => $this->variable($value, $scope),
            default => $this->types->unknown('a value whose type the source does not declare'),
        };
    }

    /**
     * @param list<Expr> $values
     * @param Scope $scope
     * @return Found
     */
    private function values(array $values, array $scope): array
    {
        return $this->types->all(array_map(fn (Expr $value): array => $this->value($value, $scope), $values));
    }

    private function isNumber(Expr $value): bool
    {
        return $value instanceof Int_ || $value instanceof Float_;
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function closure(Closure|ArrowFunction $closure, array $scope): array
    {
        $declared = $this->types->type($closure->returnType, $scope['class'], 'a closure without a return type');

        return $this->types->isArray($closure->returnType)
            ? $this->types->all([$declared, $this->contents($closure, (string) $closure->getDocComment()?->getText(), $scope)])
            : $declared;
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function contents(FunctionLike $function, string $doc, array $scope): array
    {
        $scope = [...$scope, 'function' => $function];
        $body = $this->values(FunctionBodyReader::returned($function), $scope);
        $stated = DocTypeReader::returned($doc);
        $proof = $stated instanceof TypeNode ? DocTypeReader::shape($stated, $scope['names']) : null;

        if ($proof !== null && $proof['unknown'] === []) {
            return $this->types->all([$proof, ['classes' => $body['classes'], 'unknown' => []]]);
        }

        return $body['unknown'] === [] ? $body : $this->types->all([$proof ?? $this->types->none(), $body]);
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function constant(ClassConstFetch $value, array $scope): array
    {
        if (! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return $this->types->unknown('a constant the source does not name');
        }

        if ($value->name->toLowerString() === 'class') {
            return $this->types->none();
        }

        $owner = $this->types->resolve($value->class, $scope['class']);
        $name = $value->name->toString();

        if (enum_exists($owner) && new ReflectionEnum($owner)->hasCase($name)) {
            return $this->types->classes($owner);
        }

        if (defined($owner . '::' . $name)) {
            return $this->reflections->constant($owner . '::' . $name);
        }

        foreach ($scope['class']?->getConstants() ?? [] as $constants) {
            foreach ($constants->consts as $constant) {
                if ($constant->name->toString() === $name && $scope['class']?->namespacedName?->toString() === $owner) {
                    return $this->value($constant->value, $scope);
                }
            }
        }

        return $this->types->unknown('the constant ' . $owner . '::' . $name . ', which cannot be read');
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function staticCall(StaticCall $value, array $scope): array
    {
        if (! $value->class instanceof Name || ! $value->name instanceof Identifier) {
            return $this->types->unknown('a static call whose target the source does not name');
        }

        return $this->method($this->types->resolve($value->class, $scope['class']), $value->name->toString(), $scope);
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function methodCall(MethodCall $value, array $scope): array
    {
        if (! $value->var instanceof Variable || $value->var->name !== 'this' || ! $value->name instanceof Identifier || ! $scope['class'] instanceof ClassLike) {
            return $this->types->unknown('a method call on a value: wrap it in a closure with a return type and, for an array, a @return shape');
        }

        return $this->method((string) $scope['class']->namespacedName?->toString(), $value->name->toString(), $scope);
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function method(string $owner, string $method, array $scope): array
    {
        $class = $scope['class'];
        $declared = $class instanceof ClassLike && $class->namespacedName?->toString() === $owner ? $class->getMethod($method) : null;

        if ($declared instanceof ClassMethod) {
            $native = $this->types->type($declared->returnType, $class, $method . '() without a return type');
            $key = $owner . '::' . $method;

            return $this->types->isArray($declared->returnType) && ! in_array($key, $scope['seen'], true)
                ? $this->types->all([$native, $this->contents($declared, (string) $declared->getDocComment()?->getText(), [...$scope, 'seen' => [...$scope['seen'], $key]])])
                : $native;
        }

        return $this->reflections->method($owner, $method);
    }

    /**
     * @param Scope $scope
     * @return Found
     */
    private function functionCall(FuncCall $value, array $scope): array
    {
        $name = $value->name instanceof Name ? $value->name->toString() : '';
        $lower = mb_strtolower($name);

        if (! $value->isFirstClassCallable() && ($lower === 'array_map' || isset(self::PASSES_ON[$lower]))) {
            return $this->handedOn($lower, $value, $scope);
        }

        if (in_array($lower, self::SCALAR_ARRAYS, true)) {
            return $this->types->none();
        }

        return $this->reflections->call($name);
    }

    /**
     * @param Scope $scope
     * @return Found what an array_map or a function that hands on its arrays ends up with
     */
    private function handedOn(string $name, FuncCall $call, array $scope): array
    {
        $arguments = array_values($call->getArgs());
        $values = array_map(static fn (Arg $argument): Expr => $argument->value, $arguments);

        if ($name === 'array_map') {
            $callback = array_shift($values);
            $doc = ($arguments[0] ?? null)?->getDocComment();

            if ($callback instanceof Expr && ! $callback instanceof ConstFetch) {
                if ($doc !== null && ! $callback->getDocComment() instanceof Doc) {
                    $callback->setDocComment($doc);
                }

                return $this->callback($callback, $scope);
            }

            return $this->values($values, $scope);
        }

        [$first, $count] = self::PASSES_ON[$name];

        return $this->values(array_slice($values, $first, $count), $scope);
    }

    /**
     * @param Scope $scope
     * @return Found what the result of a callback can be
     */
    private function callback(Expr $callback, array $scope): array
    {
        if (($callback instanceof Closure || $callback instanceof ArrowFunction) && ! $callback->returnType instanceof Node) {
            return $this->contents($callback, (string) $callback->getDocComment()?->getText(), $scope);
        }

        if ($callback instanceof String_) {
            return $this->reflections->call($callback->value);
        }

        return $this->value($callback, $scope);
    }

    /**
     * @param Scope $scope
     * @return Found what is put into a variable of the function, and what its declaration as a parameter says
     */
    private function variable(Variable $variable, array $scope): array
    {
        $name = $variable->name;
        $function = $scope['function'];
        $unknown = $this->types->unknown('a variable that is no typed parameter: pass a closure with a return type');

        if (! is_string($name) || ! $function instanceof FunctionLike) {
            return $unknown;
        }

        if (in_array('$' . $name, $scope['seen'], true)) {
            return $this->types->none();
        }

        $scope['seen'][] = '$' . $name;
        $assigned = FunctionBodyReader::assigned($function, $name);
        $found = $assigned === [] ? [] : [$this->values($assigned, $scope)];
        $parameter = array_find($function->getParams(), static fn (Param $parameter): bool => $parameter->var instanceof Variable && $parameter->var->name === $name);

        if ($parameter === null) {
            return $found === [] ? $unknown : $this->types->all($found);
        }

        $found[] = $this->types->type($parameter->type, $scope['class'], 'a parameter without a type');

        if ($this->types->isArray($parameter->type)) {
            $stated = DocTypeReader::variable((string) $function->getDocComment()?->getText(), $name);
            $found[] = $stated instanceof TypeNode
                ? DocTypeReader::shape($stated, $scope['names'])
                : $this->types->unknown('an array parameter whose values no docblock proves');
        }

        return $this->types->all($found);
    }
}
