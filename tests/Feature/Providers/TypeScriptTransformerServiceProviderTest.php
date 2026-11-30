<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Tests\Support\SourceSandbox;

it('writes the committed types of the frontend, so a change of a Data class or an enum comes with its regenerated file', function (): void {
    $directory = SourceSandbox::create(['.gitkeep' => '']);

    try {
        config(['frontend.types_path' => $directory]);
        Artisan::call('typescript:transform', ['--silent' => true]);

        expect(file_get_contents($directory . '/generated.ts'))->toBe(file_get_contents(resource_path('js/types/generated.ts')));
    } finally {
        SourceSandbox::remove($directory);
    }
});
