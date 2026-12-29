<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\UnionType;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * @phpstan-type Found array{classes: list<string>, unknown: list<string>}
 *
 * @phpstan-import-type Declared from DeclaredPropertyReader
 */
final readonly class DeclaredTypeReader
{
    private const array PLAIN = ['array', 'string', 'int', 'float', 'bool', 'null', 'false', 'true'];

    /**
     * @param list<string> $projectNamespaces the namespace prefixes whose classes are read property by property
     */
    public function __construct(private array $projectNamespaces)
    {
    }

    /**
     * @return Found the classes the properties of a project class declare, one level deep
     */
    public function nested(string $class): array
    {
        if (enum_exists($class)) {
            return $this->none();
        }

        if (! class_exists($class)) {
            return $this->unknown($class . ' is not a class that can be loaded');
        }

        $found = [];

        foreach (DeclaredPropertyReader::of($class) as $property) {
            if ($this->isProject($property['class'])) {
                $found[] = $this->property($property);
            }
        }

        return $this->all($found);
    }

    public function isArray(?Node $type): bool
    {
        return match (true) {
            $type instanceof Identifier => in_array($type->toLowerString(), ['array', 'iterable'], true),
            $type instanceof NullableType => $this->isArray($type->type),
            $type instanceof UnionType => array_any($type->types, $this->isArray(...)),
            default => false,
        };
    }

    public function isProject(string $class): bool
    {
        return array_any($this->projectNamespaces, static fn (string $namespace): bool => str_starts_with($class, $namespace));
    }

    /**
     * @return Found
     */
    public function type(?Node $type, ?ClassLike $class, string $missing): array
    {
        return match (true) {
            $type instanceof Identifier => in_array($type->toLowerString(), self::PLAIN, true) ? $this->none() : $this->unknown('the type ' . $type->toString() . ', which can hold any object'),
            $type instanceof Name => $this->classes($this->resolve($type, $class)),
            $type instanceof NullableType => $this->type($type->type, $class, $missing),
            $type instanceof UnionType, $type instanceof IntersectionType => $this->all(array_map(fn (Node $member): array => $this->type($member, $class, $missing), array_values($type->types))),
            default => $this->unknown($missing),
        };
    }

    /**
     * @return Found
     */
    public function reflected(ReflectionType $type, string $owner, string $where): array
    {
        if ($type instanceof ReflectionUnionType) {
            return $this->all(array_map(fn (ReflectionType $member): array => $this->reflected($member, $owner, $where), array_values($type->getTypes())));
        }

        if (! $type instanceof ReflectionNamedType) {
            return $this->unknown($where . ' declares an intersection');
        }

        $name = $type->getName();

        return match (true) {
            in_array($name, ['self', 'static'], true) => $this->classes($owner),
            ! $type->isBuiltin() => $this->classes($name),
            in_array($name, self::PLAIN, true) => $this->none(),
            default => $this->unknown($where . ' declares ' . $name . ', which can hold any object'),
        };
    }

    /**
     * @return Found
     */
    public function none(): array
    {
        return ['classes' => [], 'unknown' => []];
    }

    /**
     * @return Found
     */
    public function classes(string $class): array
    {
        return ['classes' => [$class], 'unknown' => []];
    }

    /**
     * @return Found
     */
    public function unknown(string $reason): array
    {
        return ['classes' => [], 'unknown' => [$reason]];
    }

    /**
     * @param array<Found> $found
     * @return Found
     */
    public function all(array $found): array
    {
        return [
            'classes' => array_values(array_unique(array_merge([], ...array_column($found, 'classes')))),
            'unknown' => array_values(array_unique(array_merge([], ...array_column($found, 'unknown')))),
        ];
    }

    public function resolve(Name $name, ?ClassLike $class): string
    {
        return in_array($name->toLowerString(), ['self', 'static'], true) ? (string) $class?->namespacedName?->toString() : $name->toString();
    }

    /**
     * @param Declared $property
     */
    private function imported(array $property, string $name): ?string
    {
        $first = explode('\\', $name)[0];
        $resolved = match (true) {
            str_starts_with($name, '\\') => mb_substr($name, 1),
            isset($property['imports'][$first]) => $property['imports'][$first] . mb_substr($name, mb_strlen($first)),
            default => $property['namespace'] . '\\' . $name,
        };

        return class_exists($resolved) ? $resolved : null;
    }

    /**
     * @param Declared $property
     * @return Found
     */
    private function property(array $property): array
    {
        $where = $property['class'] . '::$' . $property['name'];

        if ($property['type'] === null) {
            return $this->unknown($where . ' has no type');
        }

        $found = [$this->type($property['type'], $property['node'], $where . ' has a type the guard cannot read')];
        if ($this->isArray($property['type']) && $property['collectionOf'] === []) {
            $stated = DocTypeReader::variable($property['comment'], $property['name']);
            $found[] = $stated instanceof TypeNode
                ? DocTypeReader::shape($stated, ['imports' => $property['imports'], 'namespace' => $property['namespace']])
                : $this->unknown('an array whose values no docblock proves');
        }

        $found = [$this->within($where, $this->all($found)), ...array_map($this->classes(...), $property['collectionOf'])];
        preg_match_all('/(?<![$\w\\\\])\\\\?[A-Z][A-Za-z0-9_\\\\]*/', (string) preg_replace('/@[a-z-]+/', '', $property['doc']), $names);

        foreach ($names[0] as $name) {
            $resolved = $this->imported($property, $name);

            if ($resolved !== null) {
                $found[] = $this->classes($resolved);
            }
        }

        return $this->all($found);
    }

    /**
     * @param Found $found
     * @return Found
     */
    private function within(string $where, array $found): array
    {
        return ['classes' => $found['classes'], 'unknown' => array_map(static fn (string $reason): string => $where . ' declares ' . $reason, $found['unknown'])];
    }
}
