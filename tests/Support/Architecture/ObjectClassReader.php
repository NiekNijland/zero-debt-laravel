<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Clone_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;

final class ObjectClassReader
{
    /**
     * @return list<string>|null the classes of the object an expression holds, as far as the function names them; null when it does not
     */
    public static function of(Expr $value, ?FunctionLike $function): ?array
    {
        $built = self::built($value);

        if ($built !== null) {
            return [$built];
        }

        if ($value instanceof Clone_) {
            return self::of($value->expr, $function);
        }

        if (! $value instanceof Variable || ! is_string($value->name) || ! $function instanceof FunctionLike) {
            return null;
        }

        $assigned = FunctionBodyReader::assigned($function, $value->name);

        if ($assigned !== []) {
            $classes = array_map(self::built(...), $assigned);

            return in_array(null, $classes, true) ? null : array_values(array_unique(array_filter($classes, is_string(...))));
        }

        foreach ($function->getParams() as $parameter) {
            $type = $parameter->type instanceof NullableType ? $parameter->type->type : $parameter->type;

            if ($parameter->var instanceof Variable && $parameter->var->name === $value->name && $type instanceof Name) {
                return [$type->toString()];
            }
        }

        return null;
    }

    /**
     * @return string|null the class of a new object, also after fluent calls on it
     */
    private static function built(Expr $value): ?string
    {
        while ($value instanceof MethodCall) {
            $value = $value->var;
        }

        return $value instanceof New_ && $value->class instanceof Name ? $value->class->toString() : null;
    }
}
