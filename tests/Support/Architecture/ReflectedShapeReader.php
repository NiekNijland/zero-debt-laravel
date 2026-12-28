<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;

/**
 * @phpstan-type Found array{classes: list<string>, unknown: list<string>}
 */
final readonly class ReflectedShapeReader
{
    private const array CONTAINERS = ['array', 'iterable'];

    public function __construct(private DeclaredTypeReader $types)
    {
    }

    /**
     * @return Found what a public method of a loaded class returns
     */
    public function method(string $owner, string $method): array
    {
        $public = class_exists($owner) ? new ReflectionClass($owner)->getMethods(ReflectionMethod::IS_PUBLIC) : [];
        $reflected = array_find($public, static fn (ReflectionMethod $candidate): bool => $candidate->getName() === $method);
        $where = $owner . '::' . $method . '()';

        if ($reflected === null) {
            return $this->types->unknown($where . ' cannot be read');
        }

        $type = $reflected->getReturnType();

        if ($type === null) {
            return $this->types->unknown($where . ' has no return type');
        }

        $native = $this->types->reflected($type, $owner, $where);

        if (! $type instanceof ReflectionNamedType || ! in_array($type->getName(), self::CONTAINERS, true)) {
            return $native;
        }

        $stated = DocTypeReader::returned((string) $reflected->getDocComment());

        if (! $stated instanceof TypeNode) {
            return $this->types->unknown($where . ' returns an array whose values no docblock proves');
        }

        $file = (string) $reflected->getFileName();
        $names = [
            'imports' => is_file($file) ? DeclaredPropertyReader::imports(PhpSource::resolved((string) file_get_contents($file))) : [],
            'namespace' => $reflected->getDeclaringClass()->getNamespaceName(),
        ];

        return $this->types->all([$native, DocTypeReader::shape($stated, $names)]);
    }

    /**
     * @return Found what the return type of a function proves
     */
    public function call(string $function): array
    {
        if (! function_exists($function)) {
            return $this->types->unknown('a call of a function the guard cannot read');
        }

        $type = new ReflectionFunction($function)->getReturnType();

        if (! $type instanceof ReflectionType) {
            return $this->types->unknown($function . '() has no return type');
        }

        return $type instanceof ReflectionNamedType && in_array($type->getName(), self::CONTAINERS, true)
            ? $this->types->unknown($function . '() returns an array that can hold any object')
            : $this->types->reflected($type, '', $function . '()');
    }

    /**
     * @return Found the classes of the objects the value of a defined constant holds
     */
    public function constant(string $name): array
    {
        $value = [constant($name)];
        $classes = [];
        array_walk_recursive($value, static function (mixed $item) use (&$classes): void {
            if (is_object($item)) {
                $classes[] = $item::class;
            }
        });

        return ['classes' => array_values(array_unique($classes)), 'unknown' => []];
    }
}
