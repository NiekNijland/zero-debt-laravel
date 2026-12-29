<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Ssr\SsrException;
use Tests\Support\Providers\ProductionBoot;

afterEach(function (): void {
    ProductionBoot::reset();
});

it('makes the models strict in every environment', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue()
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue()
        ->and(Model::isAutomaticallyEagerLoadingRelationships())->toBeFalse();
});

it('hands out immutable dates', function (): void {
    expect(now())->toBeInstanceOf(CarbonImmutable::class);
});

it('requires a twelve character password in every environment', function (): void {
    $rule = Password::default();

    expect($rule)->toBeInstanceOf(Password::class)
        ->and(validator(['password' => 'Short1'], ['password' => [Password::default()]])->fails())->toBeTrue()
        ->and(validator(['password' => 'LongEnough123'], ['password' => [Password::default()]])->passes())->toBeTrue();
});

it('forces https urls in production', function (): void {
    ProductionBoot::run();

    expect(URL::to('/x'))->toStartWith('https://');
});

it('keeps http urls outside production', function (): void {
    expect(URL::to('/x'))->toStartWith('http://');
});

it('refuses destructive commands in production', function (): void {
    ProductionBoot::run();

    expect(Artisan::call('db:wipe'))->toBe(1)
        ->and(Artisan::output())->toContain('prohibited');
});

it('allows destructive commands outside production', function (): void {
    expect(Artisan::call('db:wipe'))->toBe(0);
});

it('reports a lazy loading violation in production instead of throwing', function (): void {
    ProductionBoot::run();
    Exceptions::fake();
    User::factory()->count(2)->create();

    $user = User::query()->get()->firstOrFail();
    expect($user->tokens)->toBeEmpty();

    Exceptions::assertReported(LazyLoadingViolationException::class);
});

it('throws on a missing attribute in production too', function (): void {
    ProductionBoot::run();
    User::factory()->create();
    $user = User::query()->select('id')->firstOrFail();

    expect(fn (): string => $user->email)->toThrow(MissingAttributeException::class);
});

it('checks the password against known breaches in production only', function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
    ProductionBoot::run();

    expect(validator(['password' => 'LongEnough123'], ['password' => [Password::default()]])->passes())->toBeTrue();

    Http::assertSentCount(1);
});

it('does not check breaches outside production', function (): void {
    Http::fake();

    validator(['password' => 'LongEnough123'], ['password' => [Password::default()]])->passes();

    Http::assertNothingSent();
});

it('serves the page for the browser to render when the server renderer fails, reports it, and waits briefly', function (): void {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Exceptions::fake();
    $limits = [];
    Http::fake(function (Request $request, array $options) use (&$limits) {
        $limits = [$options['connect_timeout'], $options['timeout']];

        return Http::response(['error' => 'the renderer broke'], 500);
    });

    $this->get('/en/about')->assertOk()->assertSee('data-page', false);

    expect($limits)->toBe([1, 2]);
    Exceptions::assertReported(SsrException::class);
});

it('asks no server renderer while the vite dev server runs and server rendering was not switched on', function (): void {
    $this->withVite();
    $hot = storage_path('framework/testing/hot-' . Str::random());
    File::ensureDirectoryExists(dirname($hot));
    File::put($hot, 'http://127.0.0.1:5173');
    Vite::useHotFile($hot);
    Exceptions::fake();
    Http::fake();

    try {
        $this->get('/en/about')->assertOk();
    } finally {
        File::delete($hot);
    }

    Http::assertNothingSent();
    Exceptions::assertNothingReported();
});
