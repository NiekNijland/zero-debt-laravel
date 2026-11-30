<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
});

it('shares the locale of the request with every page', function (string $locale, string $slug): void {
    $this->get(route('pages.show', ['locale' => $locale, 'slug' => $slug]))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('locale', $locale));
})->with([
    'english' => ['en', 'about'],
    'dutch' => ['nl', 'over'],
]);

it('shares the interface texts of the locale of the request, keyed by their path in lang/ui.php', function (): void {
    $this->get(route('pages.show', ['locale' => 'en', 'slug' => 'about']))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('translations', fn (mixed $texts): bool => $texts instanceof Collection && $texts->get('ui.skip_to_content') === 'Skip to content' && $texts->get('ui.locale.nl') === 'Dutch'));
});
