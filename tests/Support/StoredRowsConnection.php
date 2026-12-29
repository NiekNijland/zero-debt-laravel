<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use Override;
use PDO;
use RuntimeException;

final class StoredRowsConnection extends Connection implements ConnectionResolverInterface
{
    public function __construct()
    {
        parent::__construct(static fn (): PDO => throw new RuntimeException('a stored payload is restored without a database'), '', '', ['name' => 'stored-rows']);
    }

    /**
     * @param string $query
     * @param array<array-key, mixed> $bindings
     * @param bool $useReadPdo
     * @param array<array-key, mixed> $fetchUsing
     * @return list<object>
     */
    #[Override]
    public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = []): array
    {
        if (preg_match('/["`](?<column>\w+)["`] (?:= \?|in \((?<keys>[^)]*)\))/', $query, $asked) !== 1) {
            return [];
        }

        $keys = $bindings !== [] ? array_values($bindings) : array_map(mb_trim(...), explode(',', $asked['keys'] ?? ''));

        return array_map(static fn (mixed $key): object => (object) [$asked['column'] => $key], $keys);
    }

    #[Override]
    public function connection($name = null): self
    {
        return $this;
    }

    #[Override]
    public function getDefaultConnection(): string
    {
        return 'stored-rows';
    }

    #[Override]
    public function setDefaultConnection($name): void
    {
    }
}
