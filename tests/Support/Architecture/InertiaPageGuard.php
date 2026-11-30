<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\RecursiveFiles;

final readonly class InertiaPageGuard
{
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $controllerFolder,
        private string $pageFolder,
        private string $pageExtension,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $violations = [];
        $rendered = [];

        foreach ($this->inspector->phpFiles($this->root . '/' . $this->controllerFolder) as $file) {
            $source = (string) file_get_contents($file);
            $relative = mb_substr($file, mb_strlen($this->root) + 1);

            foreach ($this->inSource($source) as $message) {
                $violations[] = $relative . ':' . $message;
            }

            array_push($rendered, ...$this->components($source));
        }

        foreach (array_unique($rendered) as $component) {
            if (! is_file($this->pagePath($component))) {
                $violations[] = $this->controllerFolder . ': a controller renders "' . $component . '" and ' . $this->pageFolder . '/' . $component . $this->pageExtension . ' does not exist: the name is the path of the page below ' . $this->pageFolder;
            }
        }

        foreach ($this->pages() as $component) {
            if (! in_array($component, $rendered, true)) {
                $violations[] = $this->pageFolder . '/' . $component . $this->pageExtension . ': no controller renders "' . $component . '": a page nobody renders is dead code, delete it';
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        $violations = [];

        foreach (new NodeFinder()->find(PhpSource::parse($source), static fn (Node $node): bool => $node instanceof FuncCall || $node instanceof StaticCall) as $call) {
            if ($call instanceof FuncCall && $call->name instanceof Name && $call->name->toLowerString() === 'inertia') {
                $violations[] = $call->getStartLine() . ': the inertia() helper is a second spelling: render a page with Inertia::render(\'<folder>/<page>\', $data)';
            }

            if ($call instanceof StaticCall && $call->class instanceof Name && $call->class->getLast() === 'Inertia' && $call->name instanceof Identifier) {
                $violations = [...$violations, ...$this->staticCallViolations($call)];
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function components(string $source): array
    {
        $components = [];

        foreach (new NodeFinder()->findInstanceOf(PhpSource::parse($source), StaticCall::class) as $call) {
            $first = $call->args[0] ?? null;

            if ($call->class instanceof Name && $call->class->getLast() === 'Inertia' && $call->name instanceof Identifier && $call->name->toString() === 'render' && $first instanceof Arg && $first->value instanceof String_) {
                $components[] = $first->value->value;
            }
        }

        return $components;
    }

    /**
     * @return list<string>
     */
    private function staticCallViolations(StaticCall $call): array
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';
        $line = $call->getStartLine();
        $first = $call->args[0] ?? null;

        if ($method === 'render') {
            return $first instanceof Arg && $first->value instanceof String_
                ? []
                : [$line . ': the component of Inertia::render() is a string literal, so the page it names can be found'];
        }

        if (in_array($method, ['lazy', 'lazily'], true)) {
            return [$line . ': Inertia::' . $method . '() is the old name of a prop that is built when asked for: use Inertia::optional()'];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function pages(): array
    {
        $base = $this->root . '/' . $this->pageFolder;
        $pages = [];

        foreach (RecursiveFiles::in($base) as $entry) {
            $name = mb_substr($entry->getPathname(), mb_strlen($base) + 1);

            if ($entry->isFile() && str_ends_with($name, $this->pageExtension) && ! str_ends_with($name, '.test' . $this->pageExtension)) {
                $pages[] = mb_substr($name, 0, -mb_strlen($this->pageExtension));
            }
        }

        sort($pages);

        return $pages;
    }

    private function pagePath(string $component): string
    {
        return $this->root . '/' . $this->pageFolder . '/' . $component . $this->pageExtension;
    }
}
