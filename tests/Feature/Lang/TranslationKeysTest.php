<?php

declare(strict_types=1);

use App\Modules\Localization\Enums\Locale;
use Tests\Support\Architecture\TranslationParityGuard;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;
use Tests\Support\Translations\TranslationKeys;

$violations = static function (array $files): array {
    $files = ['app/Use.php' => "<?php\ntrans_choice('ui.key', 1);\n", ...$files];
    $root = SourceSandbox::create(array_map(Narrow::string(...), Narrow::map($files)), prefix: '.checkout-');

    try {
        return new TranslationParityGuard($root, 'lang', ['app', 'resources', 'missing'])->violations();
    } finally {
        SourceSandbox::remove($root);
    }
};

$pair = static fn (string $english, string $dutch): array => [
    'lang/en/ui.php' => "<?php\nreturn ['key' => '{$english}'];\n",
    'lang/nl/ui.php' => "<?php\nreturn ['key' => '{$dutch}'];\n",
];

dataset('languages that drifted apart', [
    'a key in one language only' => [['lang/en/ui.php' => "<?php\nreturn ['a' => ['b' => 'x']];\n", 'lang/nl/ui.php' => "<?php\nreturn [];\n"], 'ui.a.b is missing in nl'],
    'a JSON key in one language only' => [['lang/en.json' => '{"Save": "Save"}', 'lang/nl.json' => '{}'], 'Save is missing in nl'],
    'a language without the group file' => [['lang/en/ui.php' => "<?php\nreturn ['a' => 'x'];\n", 'lang/de.json' => '{}'], 'ui.a is missing in de'],
    'another placeholder' => [$pair('Hi :name', 'Hoi :naam'), 'ui.key has other placeholders per language (en: :name, nl: :naam)'],
    'a plural form too many' => [$pair('one|many|more', 'een|meer'), 'ui.key has 3 plural forms in en, which needs 2'],
    'a plural in one language only' => [$pair('one|many', 'veel'), 'ui.key has 1 plural forms in nl, which needs 2'],
    'another placeholder that differs in its digit' => [$pair('See :line1', 'Zie :line2'), 'ui.key has other placeholders per language (en: :line1, nl: :line2)'],
    'a language with too few forms for its grammar' => [['lang/en/ui.php' => "<?php\nreturn ['key' => 'file|files'];\n", 'lang/pl/ui.php' => "<?php\nreturn ['key' => 'plik|pliki'];\n"], 'ui.key has 2 plural forms in pl, which needs 3'],
    'another plural condition' => [$pair('{0} none|[1,*] some', '{1} een|[2,*] wat'), 'other plural forms'],
]);

it('detects a language that lacks a key, a placeholder or a plural form', function (array $files, string $reason) use ($violations): void {
    expect(implode("\n", $violations($files)))->toContain($reason);
})->with('languages that drifted apart');

dataset('spellings that choose a plural form', [
    'the helper' => ['app/A.php', "<?php\ntrans_choice('ui.key', 2);\n"],
    'the facade' => ['app/A.php', "<?php\nuse Illuminate\\Support\\Facades\\Lang;\nLang::choice('ui.key', 2);\n"],
    'the translator of the container' => ['app/A.php', "<?php\napp('translator')->choice('ui.key', 2);\n"],
    'the helper without a key' => ['app/A.php', "<?php\ntrans()->choice('ui.key', 2);\n"],
    'an injected translator' => ['app/A.php', "<?php\nfunction a(\\Illuminate\\Contracts\\Translation\\Translator \$translator): void { \$translator->choice('ui.key', 2); }\n"],
    'a view' => ['resources/views/a.blade.php', "<p>@choice('ui.key', 2)</p>\n"],
    'a helper in a view' => ['resources/views/a.blade.php', "<p>{{ trans_choice('ui.key', 2) }}</p>\n"],
]);

it('counts the forms of a key that any spelling chooses from', function (string $path, string $source) use ($violations, $pair): void {
    $files = [...$pair('one|many|more', 'een|meer'), 'app/Use.php' => "<?php\n", $path => $source];

    expect(implode("\n", $violations($files)))->toContain('ui.key has 3 plural forms in en, which needs 2');
})->with('spellings that choose a plural form');

it('reads a bar as text where nothing chooses a form', function () use ($violations, $pair): void {
    $unused = ['app/Use.php' => "<?php\n__('ui.key');\n\$menu->choice('ui.key');\n"];

    expect($violations([...$pair('Home | Shop | About', 'Start | Winkel'), ...$unused]))->toBe([])
        ->and($violations([...$pair('[Beta] A | B | C', '[Beta] A | B'), ...$unused]))->toBe([]);
});

it('counts the forms of a text with a condition, also without a call it can see', function () use ($violations, $pair): void {
    expect(implode("\n", $violations([...$pair('{0} none|{1} one|[2,*] some', '{0} geen|[1,*] wat'), 'app/Use.php' => "<?php\n"])))->toContain('other plural forms');
});

it('refuses a choice whose key the source does not name', function () use ($violations, $pair): void {
    expect($violations([...$pair('a', 'b'), 'app/Use.php' => "<?php\ntrans_choice(\$key, 2);\n"]))
        ->toBe(['app/Use.php:2: a plural is chosen from a key the source does not name: pass the key as a string']);
});

it('accepts the same keys, placeholders in another order and the same plural forms', function () use ($violations, $pair): void {
    expect($violations($pair(':count file of :name|:count files of :name', ':name: :count bestand|:name: :count bestanden')))->toBe([])
        ->and($violations($pair('{0} none|[1,*] :count', '{0} geen|[1,*] :count')))->toBe([])
        ->and($violations(['lang/en.json' => '{"a|b": "x"}', 'lang/nl.json' => '{"a|b": "y"}']))->toBe([]);
});

it('accepts the number of plural forms each language needs', function () use ($violations): void {
    $files = static fn (array $texts): array => array_combine(
        array_map(static fn (string $locale): string => 'lang/' . $locale . '/ui.php', array_keys($texts)),
        array_map(static fn (mixed $text): string => "<?php\nreturn ['key' => '" . Narrow::string($text) . "'];\n", array_values($texts)),
    );

    expect($violations($files(['en' => ':count file|:count files', 'pl' => ':count plik|:count pliki|:count plików', 'ja' => ':count ファイル'])))->toBe([])
        ->and($violations($files(['en' => '{0} none|[1,*] :count', 'pl' => '{0} brak|{1} :count|[2,4] :count|[5,*] :count'])))->toBe([]);
});

it('leaves the published translations of packages alone', function () use ($violations, $pair): void {
    expect($violations([...$pair('Hi', 'Hoi'), 'lang/vendor/mail/en/html.php' => "<?php\nreturn ['footer' => 'x'];\n"]))->toBe([]);
});

it('keeps the keys, placeholders and plural forms of every language the same', function (): void {
    expect(new TranslationParityGuard(dirname(__DIR__, 3), 'lang', ['app', 'bootstrap', 'resources', 'routes'])->violations())->toBe([]);
});

it('has a language file for every locale', function (): void {
    foreach (Locale::cases() as $locale) {
        expect(TranslationKeys::defined($locale->value))->not->toBe([]);
    }
});

it('defines every key the code uses', function (): void {
    expect(array_values(array_diff(TranslationKeys::used(), array_keys(TranslationKeys::defined('en')))))->toBe([]);
});

it('uses every key it defines, apart from the files the framework reads', function (): void {
    $used = TranslationKeys::used();
    $unused = array_filter(
        array_keys(TranslationKeys::defined('en')),
        static fn (string $key): bool => ! in_array(explode('.', $key)[0], TranslationKeys::FRAMEWORK_GROUPS, true)
            && ! in_array($key, $used, true),
    );

    expect(array_values($unused))->toBe([]);
});

it('has no empty text', function (): void {
    foreach (['en', 'nl'] as $locale) {
        expect(array_keys(array_filter(TranslationKeys::defined($locale), static fn (string $text): bool => $text === '')))->toBe([]);
    }
});
