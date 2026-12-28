<?php

declare(strict_types=1);

use App\Modules\Localization\Enums\Locale;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\Support\Narrow;

it('tests on the production database engine', function (): void {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(Config::string('database.connections.pgsql.driver'))->toBe('pgsql');
});

it('defaults to a supported locale with its fallback', function (): void {
    expect(Locale::tryFrom(Config::string('app.locale')))->toBeInstanceOf(Locale::class)
        ->and(Locale::tryFrom(Config::string('app.fallback_locale')))->toBeInstanceOf(Locale::class);
});

it('runs in utc', function (): void {
    expect(Config::string('app.timezone'))->toBe('UTC');
});

it('holds typed numbers for the limits', function (): void {
    expect(Config::integer('rate-limits.read'))->toBeGreaterThan(0)
        ->and(Config::integer('rate-limits.write'))->toBeGreaterThan(0)
        ->and(Config::integer('sanctum.expiration'))->toBeGreaterThan(0);
});

it('builds no object from a cached payload', function (): void {
    expect(config('cache.serializable_classes'))->toBeFalse();
});

it('gives the server renderer a short limit and falls back to the browser', function (): void {
    expect(config('inertia.ssr.connect_timeout'))->toBe(1)
        ->and(config('inertia.ssr.timeout'))->toBe(2)
        ->and(config('inertia.ssr.throw_on_error'))->toBeFalse();
});

it('leaves server rendering off until a project has a bundle, and reads every ssr setting of the package from the environment', function (): void {
    expect(config('inertia.ssr.enabled'))->toBeFalse();

    $given = [
        'INERTIA_SSR_ENABLED' => 'true', 'INERTIA_SSR_RUNTIME' => 'bun', 'INERTIA_SSR_ENSURE_RUNTIME_EXISTS' => 'true', 'INERTIA_SSR_URL' => 'http://ssr:1',
        'INERTIA_SSR_HOT_URL' => 'http://hot:2', 'INERTIA_SSR_TIMEOUT' => '7', 'INERTIA_SSR_ENSURE_BUNDLE_EXISTS' => 'false', 'INERTIA_SSR_THROW_ON_ERROR' => 'true',
    ];

    foreach ($given as $key => $value) {
        $_SERVER[$key] = $value;
    }

    try {
        $ssr = Arr::array(Narrow::map(require base_path('config/inertia.php')), 'ssr');
    } finally {
        foreach (array_keys($given) as $key) {
            unset($_SERVER[$key]);
        }
    }

    expect($ssr)->toMatchArray([
        'enabled' => true, 'runtime' => 'bun', 'ensure_runtime_exists' => true, 'url' => 'http://ssr:1', 'hot_url' => 'http://hot:2',
        'timeout' => 7, 'ensure_bundle_exists' => false, 'throw_on_error' => true,
    ]);
});

it('keeps a limit on a render when the timeout of the environment is empty or zero', function (string $given): void {
    $_SERVER['INERTIA_SSR_TIMEOUT'] = $given;

    try {
        $ssr = Arr::array(Narrow::map(require base_path('config/inertia.php')), 'ssr');
    } finally {
        unset($_SERVER['INERTIA_SSR_TIMEOUT']);
    }

    expect($ssr['timeout'])->toBe(2);
})->with(['', '0', '-1']);

it('authenticates by token only', function (): void {
    expect(Config::string('auth.defaults.guard'))->toBe('sanctum')
        ->and(Config::array('sanctum.stateful'))->toBe([])
        ->and(Config::array('sanctum.guard'))->toBe([]);
});
