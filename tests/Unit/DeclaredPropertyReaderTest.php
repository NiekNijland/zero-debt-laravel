<?php

declare(strict_types=1);

use Tests\Support\Architecture\DeclaredPropertyReader;
use Tests\Support\CachedLineExample;
use Tests\Support\CachedOrderExample;
use Tests\Support\QueuedPayloadExample;

uses()->group('arch');

it('reads the promoted and the body properties of a class with their declaring class', function (): void {
    $found = DeclaredPropertyReader::of(QueuedPayloadExample::class);

    expect(array_column($found, 'name'))->toEqualCanonicalizing(['note', 'orderId', 'reference'])
        ->and(array_unique(array_column($found, 'class')))->toBe([QueuedPayloadExample::class]);
});

it('reads the documented items of a promoted array property', function (): void {
    $lines = array_find(DeclaredPropertyReader::of(CachedOrderExample::class), static fn (array $property): bool => $property['name'] === 'lines');

    expect($lines['doc'] ?? '')->toBe('list<CachedLineExample>');
});

it('reads an object that was built, not only its name', function (): void {
    expect(array_column(DeclaredPropertyReader::of(CachedOrderExample::empty()::class), 'name'))->toBe(['status', 'lines'])
        ->and(array_column(DeclaredPropertyReader::of(new CachedLineExample('sku', 1)::class), 'name'))->toBe(['sku', 'quantity']);
});

it('reads nothing of a name that is no class', function (): void {
    expect(DeclaredPropertyReader::of('Tests\Support\Nothing'))->toBe([]);
});
