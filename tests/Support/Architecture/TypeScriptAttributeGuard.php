<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;

final readonly class TypeScriptAttributeGuard
{
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $folder,
        private string $suffix,
        private string $attribute,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $violations = [];
        $classes = 0;

        foreach ($this->inspector->phpFiles($this->root . '/' . $this->folder) as $file) {
            if (! str_contains('/' . mb_substr($file, mb_strlen($this->root) + 1), '/' . $this->suffix . '/')) {
                continue;
            }

            $source = (string) file_get_contents($file);
            $classes += count($this->classNames($source));

            foreach ($this->inSource($source) as $message) {
                $violations[] = mb_substr($file, mb_strlen($this->root) + 1) . ': ' . $message;
            }
        }

        if ($classes === 0) {
            $violations[] = $this->folder . ': no class of a ' . $this->suffix . ' folder was read, so the guard has read nothing: is the folder renamed?';
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        $violations = [];

        foreach (new NodeFinder()->findInstanceOf(PhpSource::parse($source), Class_::class) as $class) {
            $names = [];

            foreach ($class->attrGroups as $group) {
                foreach ($group->attrs as $attribute) {
                    $names[] = $this->shortName($attribute);
                }
            }

            if (! in_array($this->attribute, $names, true)) {
                $violations[] = $class->getStartLine() . ': ' . ($class->name?->toString() ?? 'a class') . ' carries no #[' . $this->attribute . ']: a data class is generated into the frontend types by the one generator, so a change of it is a change of the types';
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private function classNames(string $source): array
    {
        return array_values(array_map(
            static fn (Class_ $class): string => $class->name?->toString() ?? '',
            new NodeFinder()->findInstanceOf(PhpSource::parse($source), Class_::class),
        ));
    }

    private function shortName(Attribute $attribute): string
    {
        return $attribute->name->getLast();
    }
}
