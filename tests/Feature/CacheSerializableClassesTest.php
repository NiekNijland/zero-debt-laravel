<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Tests\Support\CachedOrderExample;

it('hands no object back from a store of the application, and arrays as they went in', function (string $store): void {
    Cache::store($store)->put('order', CachedOrderExample::empty(), 60);
    Cache::store($store)->put('rows', [['id' => 1]], 60);

    expect(Cache::store($store)->get('order'))->toBeInstanceOf(__PHP_Incomplete_Class::class)
        ->and(Cache::store($store)->get('rows'))->toBe([['id' => 1]]);
})->with(['array', 'database']);

it('would build the object without the key, as the framework does by default', function (): void {
    config(['cache.serializable_classes' => null]);
    Cache::forgetDriver('database');
    Cache::store('database')->put('order', CachedOrderExample::empty(), 60);

    expect(Cache::store('database')->get('order'))->toBeInstanceOf(CachedOrderExample::class);
});
