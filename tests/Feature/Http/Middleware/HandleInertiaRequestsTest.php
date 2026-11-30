<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

it('shares the locale of the application, so a layout can read it on every page', function (string $locale): void {
    App::setLocale($locale);

    expect(new HandleInertiaRequests()->share(Request::create('/'))['locale'])->toBe($locale);
})->with(['en', 'nl']);

it('shares the interface texts of the locale of the request, keyed by their path in lang/ui.php', function (): void {
    App::setLocale('nl');

    expect(new HandleInertiaRequests()->share(Request::create('/'))['translations'])->toBe([
        'ui.language' => 'Taal',
        'ui.locale.en' => 'Engels',
        'ui.locale.nl' => 'Nederlands',
        'ui.skip_to_content' => 'Ga naar de inhoud',
    ]);
});
