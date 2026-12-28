<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use PhpToken;

/**
 * @phpstan-import-type Write from CacheWriteReader
 */
final readonly class CacheKeyVersionGuard
{
    private const string VERSION = '/(?:^|[:._-])v\d+(?=$|[:._*-])/';

    private CacheShapeReader $shapes;

    /**
     * @param string $fingerprints the committed JSON file of key template => fingerprint, relative to the root
     * @param list<string> $projectNamespaces
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
        private string $fingerprints,
        array $projectNamespaces,
    ) {
        $this->shapes = new CacheShapeReader($projectNamespaces);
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

        $path = $this->root . '/' . $this->fingerprints;
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
        $recorded = [];

        foreach (is_array($decoded) ? $decoded : [] as $template => $fingerprint) {
            $recorded[(string) $template] = is_string($fingerprint) ? $fingerprint : '';
        }

        return $this->check($sources, $recorded);
    }

    /**
     * @param array<string, string> $recorded
     * @return list<string>
     */
    public function inSource(string $source, array $recorded = []): array
    {
        return $this->check(['' => $source], $recorded);
    }

    /**
     * @param array<string, string> $sources
     * @param array<string, string> $recorded
     * @return list<string>
     */
    private function check(array $sources, array $recorded): array
    {
        $violations = [];
        $shapes = [];

        foreach ($sources as $path => $source) {
            foreach (CacheWriteReader::writes($source) as $write) {
                $where = ($path === '' ? '' : $path . ':') . $write['line'] . ': ' . $write['method'] . '() ';

                if ($write['method'] === 'putMany') {
                    $violations[] = $where . 'writes several keys at once, whose versions cannot be read: write one key per call';

                    continue;
                }

                $template = $write['key'] === null ? '*' : $this->template($write['key'], $write['class']);

                if (preg_match(self::VERSION, $template) !== 1) {
                    $violations[] = $where . 'writes the key "' . $template . '" without a version: write it at the call with a segment like :v1, so a release never reads the shape of an older one';

                    continue;
                }

                $shapes[$template][] = $this->shape($write);
            }
        }

        foreach ($shapes as $template => $parts) {
            sort($parts);
            $fingerprint = mb_substr(hash('sha256', implode("\n", array_unique($parts))), 0, 16);

            if (! isset($recorded[$template])) {
                $violations[] = 'the key "' . $template . '" has no recorded fingerprint: add "' . $template . '": "' . $fingerprint . '" to ' . $this->fingerprints;
            } elseif ($recorded[$template] !== $fingerprint) {
                $violations[] = 'the value cached under "' . $template . '" changed (now ' . $fingerprint . '): raise the version in the key, then record the new key';
            }
        }

        foreach (array_diff(array_keys($recorded), array_keys($shapes)) as $stale) {
            $violations[] = 'the fingerprint of "' . $stale . '" in ' . $this->fingerprints . ' belongs to no cache write: remove the line';
        }

        return $violations;
    }

    private function template(Expr $key, ?ClassLike $class): string
    {
        return match (true) {
            $key instanceof String_ => $key->value,
            $key instanceof InterpolatedString => implode('', array_map(
                fn (Node $part): string => $part instanceof InterpolatedStringPart ? $part->value : $this->template($part, $class),
                $key->parts,
            )),
            $key instanceof Concat => $this->template($key->left, $class) . $this->template($key->right, $class),
            $key instanceof ClassConstFetch => $this->constant($key, $class),
            $key instanceof FuncCall && $key->name instanceof Name && $key->name->toLowerString() === 'sprintf' && ($key->getArgs()[0]->value ?? null) instanceof String_ => (string) preg_replace('/%[-+ 0-9.$]*[a-zA-Z]/', '*', $key->getArgs()[0]->value->value),
            default => '*',
        };
    }

    private function constant(ClassConstFetch $fetch, ?ClassLike $class): string
    {
        if (! $fetch->class instanceof Name || ! $fetch->name instanceof Identifier) {
            return '*';
        }

        $name = $fetch->name->toString();
        $owner = in_array($fetch->class->toLowerString(), ['self', 'static'], true) ? (string) $class?->namespacedName?->toString() : $fetch->class->toString();

        if ($class instanceof ClassLike && $class->namespacedName?->toString() === $owner) {
            foreach ($class->getConstants() as $constants) {
                foreach ($constants->consts as $constant) {
                    if ($constant->name->toString() === $name && ($constant->value instanceof String_ || $constant->value instanceof Int_)) {
                        return (string) $constant->value->value;
                    }
                }
            }
        }

        $value = defined($owner . '::' . $name) ? constant($owner . '::' . $name) : null;

        return is_string($value) || is_int($value) ? (string) $value : '*';
    }

    /**
     * @param Write $write
     */
    private function shape(array $write): string
    {
        if ($write['value'] === null) {
            return '';
        }

        $printed = [$this->printed($write['value'])];
        $methods = [];
        $queue = [$write['value']];

        while ($queue !== []) {
            foreach (new NodeFinder()->findInstanceOf(array_shift($queue), CallLike::class) as $call) {
                $name = ($call instanceof MethodCall || $call instanceof StaticCall) && $call->name instanceof Identifier ? $call->name->toString() : '';
                $method = $name === '' ? null : $write['class']?->getMethod($name);

                if ($method !== null && ! isset($methods[$name])) {
                    $methods[$name] = $this->printed($method);
                    $queue[] = $method;
                }
            }
        }

        ksort($methods);
        $classes = $this->shapes->of($write['value'], $write['class'], $write['function'], $write['names'])['classes'];
        $signatures = [];

        while ($classes !== []) {
            $class = array_shift($classes);

            if (isset($signatures[$class]) || ! $this->shapes->isProject($class)) {
                continue;
            }

            $properties = array_map(
                fn (array $property): string => $property['name'] . ':' . ($property['type'] === null ? '' : $this->printed($property['type'])),
                DeclaredPropertyReader::of($class),
            );

            sort($properties);
            $signatures[$class] = $class . '{' . implode(',', $properties) . '}';
            array_push($classes, ...$this->shapes->nested($class)['classes']);
        }

        ksort($signatures);

        return implode("\n", [...$printed, ...array_values($methods), ...array_values($signatures)]);
    }

    private function printed(Node $node): string
    {
        $printer = new Standard();
        $code = $node instanceof Expr ? $printer->prettyPrintExpr($node) : $printer->prettyPrint([$node]);
        $tokens = PhpToken::tokenize('<?php ' . $code);

        $written = implode(' ', array_map(
            static fn (PhpToken $token): string => $token->text,
            array_filter($tokens, static fn (PhpToken $token): bool => ! $token->isIgnorable()),
        ));

        return (string) preg_replace('/ , (?=[\])])/', ' ', $written);
    }
}
