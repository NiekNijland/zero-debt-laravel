<?php

declare(strict_types=1);

use Inertia\Inertia;
use Tests\Support\Architecture\InertiaPageGuard;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\SourceSandbox;

uses()->group('arch');

dataset('Inertia calls that are not the one spelling', [
    'the helper' => ["<?php\nreturn inertia('page/show');\n", 'the inertia() helper is a second spelling'],
    'a component that is not a literal' => ["<?php\nreturn Inertia::render(\$name);\n", 'is a string literal'],
    'a lazy prop' => ["<?php\nreturn Inertia::render('a', ['x' => Inertia::lazy(fn () => 1)]);\n", 'use Inertia::optional()'],
]);

it('detects a page rendered in a second spelling', function (string $source, string $words): void {
    $violations = new InertiaPageGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Http/Controllers', 'resources/js/pages', '.tsx')->inSource($source);

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain($words);
})->with('Inertia calls that are not the one spelling');

it('accepts Inertia::render with a literal component, however the class is imported', function (): void {
    $guard = new InertiaPageGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Http/Controllers', 'resources/js/pages', '.tsx');

    expect($guard->inSource("<?php\nreturn Inertia::render('page/show', \$data);\n"))->toBe([])
        ->and($guard->inSource('<?php
return ' . Inertia::class . '::render(\'page/show\');
'))->toBe([])
        ->and($guard->inSource("<?php\nreturn \$this->inertia('page/show');\n"))->toBe([])
        ->and($guard->components("<?php\nInertia::render('page/show'); Inertia::render('page/index', []); Other::render('x');\n"))->toBe(['page/show', 'page/index']);
});

it('names a page that does not exist and a page that nobody renders, under a dot directory', function (): void {
    $root = SourceSandbox::create([
        'app/Http/Controllers/ShowController.php' => "<?php\nreturn Inertia::render('page/show');\n",
        'app/Http/Controllers/MissingController.php' => "<?php\nreturn Inertia::render('page/missing');\n",
        'resources/js/pages/page/show.tsx' => "export default 1;\n",
        'resources/js/pages/page/show.test.tsx' => "it('x', () => {});\n",
        'resources/js/pages/page/orphan.tsx' => "export default 2;\n",
    ], prefix: '.checkout-');

    try {
        $violations = new InertiaPageGuard(new PhpFileInspector(), $root, 'app/Http/Controllers', 'resources/js/pages', '.tsx')->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(2)
        ->and(implode("\n", $violations))->toContain('renders "page/missing" and resources/js/pages/page/missing.tsx does not exist')
        ->and(implode("\n", $violations))->toContain('no controller renders "page/orphan"');
});

it('reads the name of a page as case-sensitive, as the bundler does on Linux', function (): void {
    $root = SourceSandbox::create([
        'app/Http/Controllers/ShowController.php' => "<?php\nreturn Inertia::render('page/Show');\n",
        'resources/js/pages/page/show.tsx' => "export default 1;\n",
    ], prefix: '.checkout-');

    try {
        $violations = new InertiaPageGuard(new PhpFileInspector(), $root, 'app/Http/Controllers', 'resources/js/pages', '.tsx')->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect(implode("\n", $violations))->toContain('renders "page/Show" and resources/js/pages/page/Show.tsx does not exist');
});

it('renders every page through Inertia::render and every controller renders a page that exists', function (): void {
    expect(new InertiaPageGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Http/Controllers', 'resources/js/pages', '.tsx')->violations())->toBe([]);
});
