<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeFinder;
use ReflectionClass;

/**
 * @phpstan-type Declared array{name: string, class: string, node: ClassLike, type: Node|null, doc: string, comment: string, collectionOf: list<string>, imports: array<string, string>, namespace: string}
 */
final class DeclaredPropertyReader
{
    private const string COLLECTION_ATTRIBUTE = 'DataCollectionOf';

    /**
     * @return list<Declared> every property an object of the class has, private and inherited ones too, as the sources declare it
     */
    public static function of(string $class): array
    {
        if (! class_exists($class) && ! trait_exists($class)) {
            return [];
        }

        $reflection = new ReflectionClass($class);
        $parent = $reflection->getParentClass();
        $found = self::own($reflection->getName(), (string) $reflection->getFileName());

        foreach ([...$reflection->getTraitNames(), ...($parent === false ? [] : [$parent->getName()])] as $other) {
            $found = [...$found, ...self::of($other)];
        }

        return $found;
    }

    /**
     * @param array<Node> $statements
     * @return array<string, string>
     */
    public static function imports(array $statements): array
    {
        $imports = [];

        foreach (new NodeFinder()->find($statements, static fn (Node $node): bool => $node instanceof Use_ || $node instanceof GroupUse) as $use) {
            if (! $use instanceof Use_ && ! $use instanceof GroupUse) {
                continue;
            }

            $prefix = $use instanceof GroupUse ? $use->prefix->toString() . '\\' : '';

            foreach ($use->uses as $item) {
                $imports[$item->getAlias()->toString()] = $prefix . $item->name->toString();
            }
        }

        return $imports;
    }

    /**
     * @return list<Declared>
     */
    private static function own(string $class, string $file): array
    {
        if (! is_file($file)) {
            return [];
        }

        $statements = PhpSource::resolved((string) file_get_contents($file));
        $finder = new NodeFinder();
        $node = $finder->findFirst($statements, static fn (Node $node): bool => $node instanceof ClassLike && $node->namespacedName?->toString() === $class);

        if (! $node instanceof ClassLike) {
            return [];
        }

        $imports = self::imports($statements);
        $namespace = str_contains($class, '\\') ? mb_substr($class, 0, (int) mb_strrpos($class, '\\')) : '';
        $found = [];
        $add = static function (string $name, ?Node $type, string $doc, array $groups, string $comment) use (&$found, $class, $node, $imports, $namespace): void {
            $found[] = [
                'name' => $name, 'class' => $class, 'node' => $node, 'type' => $type, 'doc' => $doc, 'comment' => $comment,
                'collectionOf' => self::collectionOf($groups), 'imports' => $imports, 'namespace' => $namespace,
            ];
        };

        foreach ($node->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }

            foreach ($property->props as $item) {
                $doc = (string) $property->getDocComment()?->getText();
                $add($item->name->toString(), $property->type, $doc, $property->attrGroups, $doc);
            }
        }

        $constructor = $node->getMethod('__construct');

        foreach ($constructor?->getParams() ?? [] as $parameter) {
            if ($parameter->flags === 0 || ! $parameter->var instanceof Variable || ! is_string($parameter->var->name)) {
                continue;
            }

            preg_match_all('/@param\s+(.+?)\s+\$' . $parameter->var->name . '\b/', (string) $constructor?->getDocComment()?->getText(), $documented);
            $add($parameter->var->name, $parameter->type, mb_trim(implode(' ', [(string) $parameter->getDocComment()?->getText(), ...$documented[1]])), $parameter->attrGroups, (string) ($parameter->getDocComment() ?? $constructor?->getDocComment())?->getText());
        }

        return $found;
    }

    /**
     * @param array<Node\AttributeGroup> $groups
     * @return list<string>
     */
    private static function collectionOf(array $groups): array
    {
        $classes = [];

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;

                if (str_ends_with($attribute->name->toString(), self::COLLECTION_ATTRIBUTE) && $argument instanceof ClassConstFetch && $argument->class instanceof Name) {
                    $classes[] = $argument->class->toString();
                }
            }
        }

        return $classes;
    }
}
