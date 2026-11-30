<?php

declare(strict_types=1);

use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Architecture\TypeScriptAttributeGuard;
use Tests\Support\SourceSandbox;

uses()->group('arch');

it('detects a data class without the attribute of the generator', function (): void {
    $violations = new TypeScriptAttributeGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Modules', 'Data', 'TypeScript')->inSource("<?php\nnamespace App;\nfinal class OrderData extends Data {}\n");

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain('OrderData carries no #[TypeScript]')
        ->and($violations[0])->toContain('generated into the frontend types by the one generator');
});

it('accepts the attribute next to others, imported under its short name or written in full', function (): void {
    $guard = new TypeScriptAttributeGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Modules', 'Data', 'TypeScript');

    expect($guard->inSource("<?php\nuse Spatie\\TypeScriptTransformer\\Attributes\\TypeScript;\n#[MapOutputName(X::class)]\n#[TypeScript]\nfinal class A extends Data {}\n"))->toBe([])
        ->and($guard->inSource("<?php\n#[\\Spatie\\TypeScriptTransformer\\Attributes\\TypeScript]\nfinal class A extends Data {}\n"))->toBe([]);
});

it('reads the Data folders of the modules, below a checkout under a dot directory, and fails when it reads none', function (): void {
    $root = SourceSandbox::create([
        'app/Modules/Orders/Data/OrderData.php' => "<?php\nfinal class OrderData {}\n",
        'app/Modules/Orders/Actions/PlaceOrder.php' => "<?php\nfinal class PlaceOrder {}\n",
        'none/Modules/Plain.php' => "<?php\nfinal class Plain {}\n",
    ], prefix: '.checkout-');

    try {
        $violations = new TypeScriptAttributeGuard(new PhpFileInspector(), $root, 'app/Modules', 'Data', 'TypeScript')->violations();
        $none = new TypeScriptAttributeGuard(new PhpFileInspector(), $root, 'none', 'Data', 'TypeScript')->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Modules/Orders/Data/OrderData.php: 2: OrderData carries no')
        ->and($none)->toHaveCount(1)
        ->and($none[0])->toContain('has read nothing');
});

it('reads the folder below the root only, so a checkout under a directory named Data is not all violations', function (): void {
    $sandbox = SourceSandbox::create(['Data/app/Modules/Orders/Actions/PlaceOrder.php' => "<?php\nfinal class PlaceOrder {}\nfinal class Other {}\n", 'Data/app/Modules/Orders/Data/OrderData.php' => "<?php\n#[TypeScript]\nfinal class OrderData {}\n"], prefix: '.checkout-');

    try {
        $violations = new TypeScriptAttributeGuard(new PhpFileInspector(), $sandbox . '/Data', 'app/Modules', 'Data', 'TypeScript')->violations();
    } finally {
        SourceSandbox::remove($sandbox);
    }

    expect($violations)->toBe([]);
});

it('has the attribute on every data class of every module', function (): void {
    expect(new TypeScriptAttributeGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app/Modules', 'Data', 'TypeScript')->violations())->toBe([]);
});
