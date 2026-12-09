<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use RuntimeException;

final class PhpSource
{
    private const int CACHE_BYTES = 1024 * 1024 * 1024;

    /** @var array<string, list<Node>> */
    private static array $trees = [];

    /**
     * @param list<string> $words words a source cannot hide: an alias still names the class in its import, a parent class is not named in the file of its child
     */
    public static function mentions(string $source, array $words): bool
    {
        return array_any($words, static fn (string $word): bool => mb_stripos($source, $word) !== false);
    }

    /**
     * @return list<Stmt>
     */
    public static function statements(string $file): array
    {
        throw_unless(is_file($file), RuntimeException::class, "the file {$file} does not exist: a guard that reads a named file fails when it is renamed, it does not read an empty tree");

        return array_values(array_filter(
            self::resolved((string) file_get_contents($file)),
            static fn (Node $node): bool => $node instanceof Stmt,
        ));
    }

    /**
     * @return list<Stmt> the statements of a source text, names as written
     */
    public static function parse(string $source): array
    {
        return array_values(array_filter(
            self::remember('parsed', $source, static fn (): array => self::fresh($source)),
            static fn (Node $node): bool => $node instanceof Stmt,
        ));
    }

    /**
     * @return list<Stmt> the statements of a source text, names as written, in a tree no other guard reads
     */
    public static function fresh(string $source): array
    {
        return array_values(new ParserFactory()->createForHostVersion()->parse($source) ?? []);
    }

    /**
     * @param bool $preserveOriginal keep the name as written next to the resolved one (a reader that reports the spelling needs it)
     * @return list<Node> the statements of a source text with every name resolved
     */
    public static function resolved(string $source, bool $preserveOriginal = false): array
    {
        return self::remember(
            $preserveOriginal ? 'resolved-original' : 'resolved',
            $source,
            static fn (): array => self::traverse(self::fresh($source), new NameResolver(null, $preserveOriginal ? ['preserveOriginalNames' => true] : [])),
        );
    }

    /**
     * @param array<Node> $statements
     * @return list<Node>
     */
    public static function traverse(array $statements, NodeVisitor ...$visitors): array
    {
        return array_values(new NodeTraverser(...$visitors)->traverse($statements));
    }

    private static function cacheBytes(): int
    {
        $limit = ini_parse_quantity(ini_get('memory_limit'));

        return $limit > 0 ? intdiv($limit, 2) : self::CACHE_BYTES;
    }

    /**
     * @param Closure(): list<Node> $build
     * @return list<Node>
     */
    private static function remember(string $form, string $source, Closure $build): array
    {
        $key = $form . ':' . hash('xxh128', $source);

        if (isset(self::$trees[$key])) {
            return self::$trees[$key];
        }

        $tree = $build();

        if (memory_get_usage() < self::cacheBytes()) {
            self::$trees[$key] = $tree;
        }

        return $tree;
    }
}
