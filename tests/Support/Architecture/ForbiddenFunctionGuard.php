<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use PhpParser\Node;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Print_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Echo_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\Node\Stmt\Goto_;
use PhpParser\NodeFinder;

final readonly class ForbiddenFunctionGuard
{
    public const string DEBUG_MESSAGE = 'is debug output, a removed extension or global state: log it or report() it, return the value, or pass it as a parameter';

    public const string UNSAFE_MESSAGE = 'is weak or unsafe: hash with hash() or Hash, draw with random_int() or Str::random(), run a process with Process, decode with json_decode(), and assign each value by name';

    private const array DEBUG_FUNCTIONS = [
        'debug_zval_dump', 'debug_backtrace', 'debug_print_backtrace', 'dump', 'ray', 'ds', 'trap', 'var_dump', 'phpinfo', 'print_r', 'var_export', 'ereg', 'eregi',
    ];

    private const array DEBUG_PREFIXES = ['xdebug_', 'mysql_'];

    private const array UNSAFE_FUNCTIONS = [
        'md5', 'sha1', 'uniqid', 'rand', 'mt_rand', 'tempnam', 'str_shuffle', 'shuffle', 'array_rand', 'exec', 'shell_exec', 'system', 'passthru',
        'create_function', 'unserialize', 'extract', 'mb_parse_str', 'dl', 'assert',
    ];

    private const string MENTION = '/<\?=|\b(?:debug_\w+|dump|ray|ds|trap|var_dump|phpinfo|print_r|var_export|eregi?|xdebug_\w+|mysql_\w+|md5|sha1|uniqid|mt_rand|rand|tempnam|str_shuffle|shuffle|array_rand|exec|shell_exec|system|passthru|create_function|unserialize|extract|mb_parse_str|dl|assert|die|goto|global|echo|print|eval)\b/i';

    /**
     * @param list<string> $trees the folders composer autoloads, relative to the root
     * @param list<string> $unserializeIn the files that restore a payload on purpose, relative to the root
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private array $trees,
        private array $unserializeIn = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $violations = [];

        foreach ($this->trees as $tree) {
            foreach ($this->inspector->phpFiles($this->root . '/' . $tree) as $file) {
                if (preg_match(self::MENTION, (string) file_get_contents($file)) !== 1) {
                    continue;
                }

                $path = mb_substr($file, mb_strlen($this->root) + 1);

                foreach ($this->forbiddenIn(PhpSource::statements($file)) as $violation) {
                    if (! in_array($path, $this->unserializeIn, true) || ! str_contains($violation, ': unserialize ')) {
                        $violations[] = $path . ':' . $violation;
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        return preg_match(self::MENTION, $source) === 1 ? $this->forbiddenIn(PhpSource::resolved($source)) : [];
    }

    /**
     * @return array{string, string}|null
     */
    private static function describe(Node $node): ?array
    {
        $construct = match (true) {
            $node instanceof Echo_ => 'echo',
            $node instanceof Print_ => 'print',
            $node instanceof Goto_ => 'goto',
            $node instanceof Global_ => 'global',
            $node instanceof Exit_ && $node->getAttribute('kind') === Exit_::KIND_DIE => 'die',
            $node instanceof Eval_ => 'eval',
            $node instanceof FuncCall && $node->name instanceof Name && count($node->name->getParts()) === 1 => $node->name->toLowerString(),
            default => null,
        };

        return match (true) {
            $construct === null => null,
            $construct === 'eval' || in_array($construct, self::UNSAFE_FUNCTIONS, true) => [$construct, self::UNSAFE_MESSAGE],
            in_array($construct, ['echo', 'print', 'goto', 'global', 'die'], true),
            in_array($construct, self::DEBUG_FUNCTIONS, true),
            array_any(self::DEBUG_PREFIXES, static fn (string $prefix): bool => str_starts_with($construct, $prefix)) => [$construct, self::DEBUG_MESSAGE],
            default => null,
        };
    }

    /**
     * @param array<Node> $statements
     * @return list<string>
     */
    private function forbiddenIn(array $statements): array
    {
        $violations = [];

        foreach (new NodeFinder()->find($statements, static fn (Node $node): bool => self::describe($node) !== null) as $node) {
            [$construct, $message] = self::describe($node) ?? ['', ''];
            $violations[] = $node->getStartLine() . ': ' . $construct . ' ' . $message;
        }

        return $violations;
    }
}
