<?php

declare(strict_types=1);

use Tests\Support\StoredRowsConnection;

it('answers with a row per key that was asked for, and opens no database', function (): void {
    $rows = new StoredRowsConnection();

    expect($rows->select('select * from "users" where "users"."id" = ? limit 1', [5]))->toEqual([(object) ['id' => 5]])
        ->and($rows->select('select * from "users" where "users"."id" in (1, 2)'))->toEqual([(object) ['id' => '1'], (object) ['id' => '2']])
        ->and($rows->select('select * from "users"'))->toBe([])
        ->and($rows->connection())->toBe($rows)
        ->and($rows->getDefaultConnection())->toBe('stored-rows')
        ->and(static fn (): bool => $rows->statement('delete from users'))->toThrow(RuntimeException::class);
});
