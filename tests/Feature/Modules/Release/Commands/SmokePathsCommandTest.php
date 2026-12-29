<?php

declare(strict_types=1);

use App\Http\Controllers\Web\Page\ShowController;
use App\Modules\Release\Commands\SmokePathsCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\Support\SourceSandbox;

it('prints every read of the application, the pages in every language', function (): void {
    expect(Artisan::call(SmokePathsCommand::class))->toBe(0)
        ->and(preg_split('/\R/', mb_trim(Artisan::output())))->toContain('/en/about', '/nl/over');
});

it('prints paths that answer without a server error', function (): void {
    Artisan::call(SmokePathsCommand::class);

    foreach (explode("\n", mb_trim(Artisan::output())) as $path) {
        expect($this->get(mb_trim($path))->getStatusCode())->toBeLessThan(500);
    }
});

it('fails when a public route takes a value it cannot fill in', function (): void {
    Route::get('things/{thing}', ShowController::class)->name('things.show');

    expect(Artisan::call(SmokePathsCommand::class))->toBe(1)
        ->and(Artisan::output())->toContain('things/{thing}');
});

$printed = static function (): array {
    Artisan::call(SmokePathsCommand::class);

    return explode("\n", mb_trim(Artisan::output()));
};

it('prints the reads the framework serves for the application, and its closures', function () use ($printed): void {
    Route::view('legal', 'app');
    Route::inertia('terms', 'Terms');
    Route::redirect('old', 'legal');
    Route::get('plain', static fn (): string => 'ok');

    expect($printed())->toContain('/legal', '/terms', '/old', '/plain');
});

it('prints the closures of a route file when the routes are cached, and none a package declared', function () use ($printed): void {
    $root = SourceSandbox::create(['web.php' => "<?php\nuse Illuminate\\Support\\Facades\\Route;\nRoute::get('plain', static fn (): string => 'ok');\n"]);

    try {
        Route::group([], $root . '/web.php');

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $route->prepareForSerialization();
        }

        $paths = $printed();

        expect($paths)->toContain('/plain', '/en/about')
            ->and(implode("\n", $paths))->not->toContain('storage');
    } finally {
        SourceSandbox::remove($root);
    }
});

it('leaves an optional part out of a path, and the fallback out altogether', function () use ($printed): void {
    Route::get('help/{topic?}', static fn (): string => 'ok');
    Route::get('{page?}', static fn (): string => 'ok')->name('home');
    Route::fallback(static fn (): string => 'no');

    expect($printed())->toContain('/help', '/')
        ->and(implode("\n", $printed()))->not->toContain('{');
});

it('prints no route of a package', function () use ($printed): void {
    expect(implode("\n", $printed()))->not->toContain('sanctum', 'storage');
});

it('fails for a closure that needs a value', function (): void {
    Route::get('files/{file}', static fn (): string => 'ok');

    expect(Artisan::call(SmokePathsCommand::class))->toBe(1)
        ->and(Artisan::output())->toContain('files/{file}');
});
