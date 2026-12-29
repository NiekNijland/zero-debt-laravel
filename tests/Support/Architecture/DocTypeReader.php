<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Illuminate\Support\Arr;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeUnsealedTypeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\ConstTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;

/**
 * @phpstan-type Found array{classes: list<string>, unknown: list<string>}
 * @phpstan-type Names array{imports: array<string, string>, namespace: string}
 */
final class DocTypeReader
{
    private const array SCALARS = [
        'int', 'integer', 'string', 'bool', 'boolean', 'float', 'double', 'null', 'true', 'false', 'scalar', 'numeric', 'array-key',
        'positive-int', 'negative-int', 'non-negative-int', 'non-positive-int', 'non-zero-int', 'non-empty-string', 'non-falsy-string',
        'numeric-string', 'lowercase-string', 'uppercase-string', 'literal-string', 'class-string', 'truthy-string', 'never',
    ];

    private const array CONTAINERS = ['array', 'list', 'non-empty-array', 'non-empty-list', 'iterable'];

    private const array RANGES = ['int', 'class-string', 'int-mask', 'int-mask-of', 'key-of'];

    /**
     * @return TypeNode|null the type the @return tag of a docblock states
     */
    public static function returned(string $doc): ?TypeNode
    {
        return Arr::first(self::parse($doc)?->getReturnTagValues() ?? [])?->type;
    }

    /**
     * @return TypeNode|null the type a docblock states for a parameter or a property
     */
    public static function variable(string $doc, string $name): ?TypeNode
    {
        $node = self::parse($doc);

        foreach ($node?->getParamTagValues() ?? [] as $tag) {
            if ($tag->parameterName === '$' . $name) {
                return $tag->type;
            }
        }

        return Arr::first($node?->getVarTagValues() ?? [])?->type;
    }

    /**
     * @param Names $names
     * @return Found
     */
    public static function shape(TypeNode $type, array $names): array
    {
        return match (true) {
            $type instanceof IdentifierTypeNode => self::identifier($type->name, $names),
            $type instanceof NullableTypeNode => self::shape($type->type, $names),
            $type instanceof ArrayTypeNode => self::shape($type->type, $names),
            $type instanceof ConstTypeNode => ['classes' => [], 'unknown' => []],
            $type instanceof UnionTypeNode => self::all(array_values($type->types), $names),
            $type instanceof ArrayShapeNode => $type->sealed || $type->unsealedType instanceof ArrayShapeUnsealedTypeNode
                ? self::all([...array_column($type->items, 'valueType'), ...($type->unsealedType instanceof ArrayShapeUnsealedTypeNode ? [$type->unsealedType->valueType] : [])], $names)
                : ['classes' => [], 'unknown' => ['an open array shape']],
            $type instanceof GenericTypeNode => self::generic($type, $names),
            default => ['classes' => [], 'unknown' => ['the type ' . $type]],
        };
    }

    /**
     * @param list<TypeNode> $types
     * @param Names $names
     * @return Found
     */
    private static function all(array $types, array $names): array
    {
        $found = array_map(static fn (TypeNode $type): array => self::shape($type, $names), $types);

        return [
            'classes' => array_values(array_unique(array_merge([], ...array_column($found, 'classes')))),
            'unknown' => array_values(array_unique(array_merge([], ...array_column($found, 'unknown')))),
        ];
    }

    /**
     * @param Names $names
     * @return Found
     */
    private static function generic(GenericTypeNode $type, array $names): array
    {
        $outer = mb_strtolower((string) $type->type);

        if (in_array($outer, self::RANGES, true)) {
            return ['classes' => [], 'unknown' => []];
        }

        $arguments = self::all(array_values($type->genericTypes), $names);
        $container = in_array($outer, self::CONTAINERS, true) ? ['classes' => [], 'unknown' => []] : self::identifier((string) $type->type, $names);

        return ['classes' => [...$container['classes'], ...$arguments['classes']], 'unknown' => [...$container['unknown'], ...$arguments['unknown']]];
    }

    /**
     * @param Names $names
     * @return Found
     */
    private static function identifier(string $name, array $names): array
    {
        if (in_array(mb_strtolower($name), self::SCALARS, true)) {
            return ['classes' => [], 'unknown' => []];
        }

        $first = explode('\\', $name)[0];
        $class = match (true) {
            str_starts_with($name, '\\') => mb_substr($name, 1),
            isset($names['imports'][$first]) => $names['imports'][$first] . mb_substr($name, mb_strlen($first)),
            default => mb_ltrim($names['namespace'] . '\\' . $name, '\\'),
        };

        return class_exists($class) || enum_exists($class)
            ? ['classes' => [$class], 'unknown' => []]
            : ['classes' => [], 'unknown' => ['the type ' . $name . ', which can hold any object']];
    }

    private static function parse(string $doc): ?PhpDocNode
    {
        if (! str_starts_with($doc, '/**')) {
            return null;
        }

        $config = new ParserConfig([]);
        $constants = new ConstExprParser($config);
        $parser = new PhpDocParser($config, new TypeParser($config, $constants), $constants);

        return $parser->parse(new TokenIterator(new Lexer($config)->tokenize($doc)));
    }
}
