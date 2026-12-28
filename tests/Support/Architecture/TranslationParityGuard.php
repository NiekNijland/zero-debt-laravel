<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\MessageSelector;
use Illuminate\Translation\Translator as IlluminateTranslator;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use RuntimeException;
use Tests\Support\Globs;

final readonly class TranslationParityGuard
{
    private const string PACKAGES = 'vendor';

    private const string CONDITION = '/^\s*[\{\[\]]\s*(-?\d+|\*)(\s*,\s*(-?\d+|\*))?\s*[\}\[\]]/';

    private const string DIRECTIVE = '/(?:@choice|trans_choice|Lang::choice)\(\s*([\'"])(?<key>(?:(?!\1).)+)\1/';

    private const array TRANSLATOR = [Translator::class, IlluminateTranslator::class];

    /**
     * @param list<string> $sources the folders whose code and views choose plural forms
     */
    public function __construct(
        private string $root,
        private string $folder,
        private array $sources = [],
        private PhpFileInspector $inspector = new PhpFileInspector(),
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $languages = $this->languages();
        $all = array_unique(array_merge([], ...array_values(array_map(array_keys(...), $languages))));
        sort($all);
        [$chosen, $violations] = $this->chosen();

        foreach ($all as $key) {
            $texts = [];

            foreach ($languages as $locale => $lines) {
                if (isset($lines[$key])) {
                    $texts[$locale] = $lines[$key];
                } else {
                    $violations[] = $this->folder . ': ' . $key . ' is missing in ' . $locale;
                }
            }

            array_push($violations, ...$this->placeholderViolations($key, $texts), ...$this->pluralViolations($key, $texts, isset($chosen[$key])));
        }

        return $violations;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function group(string $file): array
    {
        $group = require $file;

        return is_array($group) ? $group : [];
    }

    /**
     * @param array<string, string> $texts the text of one key, by locale
     * @return list<string>
     */
    private function placeholderViolations(string $key, array $texts): array
    {
        $names = array_map($this->placeholders(...), $texts);

        return $this->differ($names) ? [$this->differing($key, 'placeholders', $names)] : [];
    }

    /**
     * @param array<string, string> $texts the text of one key, by locale
     * @return list<string>
     */
    private function pluralViolations(string $key, array $texts, bool $chosen): array
    {
        $isPlural = $chosen || array_any($texts, static fn (string $text): bool => array_any(explode('|', $text), static fn (string $form): bool => preg_match(self::CONDITION, $form) === 1));

        if (! $isPlural || array_all($texts, static fn (string $text): bool => ! str_contains($text, '|'))) {
            return [];
        }

        $violations = [];
        $conditions = [];

        foreach ($texts as $locale => $text) {
            $forms = $this->pluralForms($text);
            $needed = $this->formsNeeded($locale);

            if (array_any($forms, static fn (string $form): bool => $form !== '*')) {
                $conditions[$needed][$locale] = $forms;
            } elseif (count($forms) !== $needed) {
                $violations[] = $this->folder . ': ' . $key . ' has ' . count($forms) . ' plural forms in ' . $locale . ', which needs ' . $needed;
            }
        }

        foreach ($conditions as $forms) {
            if ($this->differ($forms)) {
                $violations[] = $this->differing($key, 'plural forms', $forms);
            }
        }

        return $violations;
    }

    /**
     * @return array{array<string, true>, list<string>} the keys a plural form is chosen from, and the calls whose key cannot be read
     */
    private function chosen(): array
    {
        $keys = [];
        $violations = [];

        foreach ($this->sources as $folder) {
            foreach (is_dir($this->root . '/' . $folder) ? $this->inspector->phpFiles($this->root . '/' . $folder) : [] as $file) {
                $source = (string) file_get_contents($file);
                preg_match_all(self::DIRECTIVE, str_ends_with($file, '.blade.php') ? $source : '', $directives);

                foreach ($directives['key'] as $key) {
                    $keys[$key] = true;
                }

                foreach ($this->choices(PhpSource::resolved($source)) as [$line, $key]) {
                    if ($key instanceof String_) {
                        $keys[$key->value] = true;
                    } else {
                        $violations[] = mb_substr($file, mb_strlen($this->root) + 1) . ':' . $line . ': a plural is chosen from a key the source does not name: pass the key as a string';
                    }
                }
            }
        }

        return [$keys, $violations];
    }

    /**
     * @param array<Node> $tree
     * @return list<array{int, Expr}> the line and the key of every call that chooses a plural form
     */
    private function choices(array $tree): array
    {
        $translators = TypedReceivers::in($tree, self::TRANSLATOR, ['translator']);
        $choices = [];

        foreach (new NodeFinder()->find($tree, static fn (Node $node): bool => $node instanceof FuncCall || $node instanceof StaticCall || $node instanceof MethodCall) as $call) {
            if (! ($call instanceof FuncCall || $call instanceof StaticCall || $call instanceof MethodCall) || $call->isFirstClassCallable()) {
                continue;
            }

            $chooses = match (true) {
                $call instanceof FuncCall => $call->name instanceof Name && $call->name->toLowerString() === 'trans_choice',
                ! $call->name instanceof Identifier || $call->name->toLowerString() !== 'choice' => false,
                $call instanceof StaticCall => $call->class instanceof Name && in_array($call->class->toString(), [Lang::class, 'Lang'], true),
                default => $translators->holds($call->var) || ($call->var instanceof FuncCall && $call->var->name instanceof Name && $call->var->name->toLowerString() === 'trans'),
            };
            $key = array_first($call->getArgs())?->value;

            if ($chooses && $key instanceof Expr) {
                $choices[] = [$call->getStartLine(), $key];
            }
        }

        return $choices;
    }

    private function formsNeeded(string $locale): int
    {
        $selector = new MessageSelector();

        return 1 + max(array_map(static fn (int $number): int => $selector->getPluralIndex($locale, $number), range(0, 200)));
    }

    /**
     * @param array<string, list<string>> $shapes
     */
    private function differ(array $shapes): bool
    {
        return count(array_unique(array_map(static fn (array $shape): string => implode(' ', $shape), $shapes))) > 1;
    }

    /**
     * @param array<string, list<string>> $shapes
     */
    private function differing(string $key, string $what, array $shapes): string
    {
        return $this->folder . ': ' . $key . ' has other ' . $what . ' per language (' . implode(', ', array_map(
            static fn (string $locale, array $shape): string => $locale . ': ' . ($shape === [] ? 'none' : implode(' ', $shape)),
            array_keys($shapes),
            $shapes,
        )) . ')';
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_][a-z0-9_]*/i', $text, $matches);
        $names = array_values(array_unique(array_map(mb_strtolower(...), $matches[0])));
        sort($names);

        return $names;
    }

    /**
     * @return list<string> one entry per plural form: its explicit condition, or a mark for a form without one
     */
    private function pluralForms(string $text): array
    {
        return array_map(
            static fn (string $form): string => preg_match('/^\s*(\{[^}]*\}|[\[\]][^\[\]]*[\[\]])/', $form, $matches) === 1 ? str_replace(' ', '', $matches[1]) : '*',
            explode('|', $text),
        );
    }

    /**
     * @return array<string, array<string, string>> the lines of every language, by locale
     */
    private function languages(): array
    {
        $base = $this->root . '/' . $this->folder;
        $locales = [];

        foreach (Globs::of($base . '/*', GLOB_ONLYDIR) as $directory) {
            if (basename($directory) !== self::PACKAGES) {
                $locales[] = basename($directory);
            }
        }

        foreach (Globs::of($base . '/*.json') as $file) {
            $locales[] = basename($file, '.json');
        }

        $languages = [];

        foreach (array_unique($locales) as $locale) {
            $lines = [];

            foreach (Globs::of($base . '/' . $locale . '/*.php') as $file) {
                foreach (Arr::dot($this->group($file), basename($file, '.php') . '.') as $key => $text) {
                    $lines[(string) $key] = is_string($text) ? $text : '';
                }
            }

            $json = $base . '/' . $locale . '.json';
            $decoded = is_file($json) ? json_decode((string) file_get_contents($json), true, flags: JSON_THROW_ON_ERROR) : [];

            foreach (is_array($decoded) ? $decoded : [] as $key => $text) {
                $lines[(string) $key] = is_string($text) ? $text : '';
            }

            $languages[$locale] = $lines;
        }

        throw_if($languages === [], RuntimeException::class, 'no language under ' . $this->folder . ': a guard over an empty tree would pass');

        return $languages;
    }
}
