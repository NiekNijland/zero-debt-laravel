<?php

declare(strict_types=1);

use Tests\Support\Architecture\RunnerSettingsGuard;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$guard = static fn (): RunnerSettingsGuard => new RunnerSettingsGuard([
    'envDir: false', 'allowOnly: false', 'passWithNoTests: false', 'expect: { requireAssertions: true }', 'restoreMocks: true', 'unstubEnvs: true', 'unstubGlobals: true',
]);
$others = "expect: { requireAssertions: true },\nrestoreMocks: true,\nunstubEnvs: true,\nunstubGlobals: true,\nallowOnly: false,\npassWithNoTests: false,\n";

it('fails a test run on a warning, a notice, a deprecation, a risky or an empty test and on output', function (string $switch): void {
    $config = simplexml_load_file(dirname(__DIR__, 2) . '/phpunit.xml');

    expect((string) ($config === false ? '' : $config->attributes()[$switch]))->toBe('true');
})->with([
    'failOnRisky', 'failOnWarning', 'failOnNotice', 'failOnDeprecation', 'failOnPhpunitDeprecation',
    'beStrictAboutTestsThatDoNotTestAnything', 'beStrictAboutOutputDuringTests',
]);

it('detects a setting that is only written, not set', function (string $line) use ($guard, $others): void {
    expect($guard()->inSource($others . $line . "\n"))->toBe(['the runner config does not set envDir: false on a line of its own, outside a comment']);
})->with([
    'left out' => [''],
    'a line comment' => ['    ' . '//' . ' envDir: false,'],
    'a block comment' => ["/*\n    envDir: false,\n*/"],
    'a string' => ["    note: 'envDir: false',"],
    'another value' => ['    envDir: false || true,'],
]);

it('accepts the settings, also after a comment and beside a glob that looks like one', function () use ($guard, $others): void {
    expect($guard()->inSource($others . "include: ['resources/**/*.test.ts'],\n    envDir: false, " . '//' . " no local .env\nexclude: ['tools/**/*.js'],\n"))->toBe([]);
});

it('reads a config under a dot directory', function () use ($guard): void {
    $root = SourceSandbox::create(['vitest.config.ts' => "// envDir: false\n"], prefix: '.checkout-');

    try {
        $violations = $guard()->violations($root . '/vitest.config.ts');
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(7);
});

it('keeps the frontend runner strict and independent of a local .env', function () use ($guard): void {
    expect($guard()->violations(dirname(__DIR__, 2) . '/vitest.config.ts'))->toBe([]);
});
