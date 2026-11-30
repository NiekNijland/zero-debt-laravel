<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

it('renders the page component in the locale of the url', function (): void {
    $this->get(route('pages.show', ['locale' => 'nl', 'slug' => 'over']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('page/show')
            ->where('page', 'about')
            ->where('locale', 'nl')
            ->where('slug', 'over')
            ->where('title', 'Over deze starter')
            ->where('urls', ['nl' => '/nl/over', 'en' => '/en/about']));

    $this->get(route('pages.show', ['locale' => 'en', 'slug' => 'about']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('title', 'About this starter'));
});

it('shares the locale and the translations of the interface with every page', function (): void {
    $this->get(route('pages.show', ['locale' => 'nl', 'slug' => 'over']))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('locale', 'nl')
            ->where('translations', ['ui.language' => 'Taal', 'ui.locale.en' => 'Engels', 'ui.locale.nl' => 'Nederlands', 'ui.skip_to_content' => 'Ga naar de inhoud']));
});

it('answers not found for an unknown slug', function (): void {
    $this->getJson(route('pages.show', ['locale' => 'en', 'slug' => 'missing']))->assertNotFound();
});

it('answers not found for an unknown locale', function (): void {
    $this->getJson(route('pages.show', ['locale' => 'de', 'slug' => 'about']))->assertNotFound();
});

it('does not name an internal class when the locale is unknown', function (): void {
    $this->getJson(route('pages.show', ['locale' => 'de', 'slug' => 'about']))
        ->assertNotFound()
        ->assertJsonMissing(['message' => 'Case [de] not found on Backed Enum [App\\Modules\\Localization\\Enums\\Locale].']);
});
