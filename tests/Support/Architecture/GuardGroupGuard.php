<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\VariadicPlaceholder;
use PhpParser\NodeFinder;
use Tests\Support\RecursiveFiles;

final readonly class GuardGroupGuard
{
    public const array RULES = ['guard-group'];

    /**
     * @param string $testFolder the folder whose own test files (`*Test.php`, not those of its subfolders) the guard step loads; a test of the group anywhere else under its parent folder runs in no step
     * @param string $guardTestSuffix the end of the name of a guard test file
     * @param string $groupMarker the text a guard test holds when it is in the guard group
     * @param string $groupCommand the arguments of the checks script that run the guard group: the group and the files the step loads, so the step never loads the whole suite to keep the group
     * @param list<string> $keptByTheOwner guard tests that carry no group on purpose, by file name
     * @param string $group the name of the guard group
     */
    public function __construct(
        private string $testFolder,
        private string $guardTestSuffix,
        private string $groupMarker,
        private string $groupCommand,
        private array $keptByTheOwner = [],
        private string $group = 'arch',
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(string $checksScript): array
    {
        $files = glob($this->testFolder . '/*' . $this->guardTestSuffix);
        $sources = [];

        foreach ($files === false ? [] : $files as $file) {
            $sources[basename($file)] = (string) file_get_contents($file);
        }

        $tests = dirname($this->testFolder);
        $elsewhere = [];

        foreach (RecursiveFiles::in($tests) as $file) {
            $path = $file->getPathname();

            if ($file->isFile() && $file->getExtension() === 'php' && ! $this->loadedByTheStep($path) && $this->joinsTheGroup($path)) {
                $elsewhere[] = mb_substr($path, mb_strlen($tests) + 1);
            }
        }

        return [...$this->inTests($sources, $checksScript), ...$this->outsideTheStep($elsewhere)];
    }

    /**
     * @param array<string, string> $sources the guard test files by name
     * @return list<string>
     */
    public function inTests(array $sources, string $checksScript): array
    {
        $violations = [];

        foreach ($sources as $name => $source) {
            if (! in_array($name, $this->keptByTheOwner, true) && ! str_contains($source, $this->groupMarker)) {
                $violations[] = '[guard-group] ' . $name . ' is not in the guard group: add `' . $this->groupMarker . '`, or a guard test runs in no step of the checks';
            }
        }

        if (! str_contains($checksScript, $this->groupCommand)) {
            $violations[] = '[guard-group] the checks script does not run the guard group over its own files (`' . $this->groupCommand . '`): a bare group loads every test of the suite to keep the guards';
        }

        return $violations;
    }

    /**
     * @param list<string> $files the test files in the group that the guard step does not load, relative to the folder of the tests
     * @return list<string>
     */
    public function outsideTheStep(array $files): array
    {
        return array_map(
            fn (string $file): string => '[guard-group] ' . $file . ' joins the group ' . $this->group . ' outside the files the guard step loads (the `*Test.php` files of ' . basename($this->testFolder) . '), and the test step leaves the group out, so no step runs it: move it there or drop the group',
            $files,
        );
    }

    private function loadedByTheStep(string $file): bool
    {
        return dirname($file) === $this->testFolder && str_ends_with($file, 'Test.php');
    }

    private function joinsTheGroup(string $file): bool
    {
        if (! str_contains((string) file_get_contents($file), $this->group)) {
            return false;
        }

        return new NodeFinder()->findFirst(PhpSource::statements($file), fn (Node $node): bool => $this->groupCall($node) || $this->groupAttribute($node) || $this->archCall($node)) instanceof Node;
    }

    private function groupCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && $node->name->toLowerString() === 'group'
            && $this->namesTheGroup($node->getArgs());
    }

    private function groupAttribute(Node $node): bool
    {
        return $node instanceof Attribute
            && $node->name->getLast() === 'Group'
            && $this->namesTheGroup($node->args);
    }

    private function archCall(Node $node): bool
    {
        return $this->group === 'arch'
            && $node instanceof FuncCall
            && $node->name instanceof Name
            && mb_strtolower($node->name->getLast()) === 'arch';
    }

    /**
     * @param array<Arg|VariadicPlaceholder> $arguments
     */
    private function namesTheGroup(array $arguments): bool
    {
        return array_any($arguments, fn (Node $argument): bool => $argument instanceof Arg && $argument->value instanceof String_ && $argument->value->value === $this->group);
    }
}
