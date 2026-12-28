<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Testing\Concerns\RunsInParallel;

it('reads the committed example environment and never a local one', function (): void {
    expect(app()->environmentFile())->toBe('.env.example')
        ->and(file_get_contents(app()->environmentFilePath()))->toContain('APP_NAME=' . Config::string('app.name'));
});

it('refuses a stray http request', function (): void {
    expect(Http::preventingStrayRequests())->toBeTrue()
        ->and(fn () => Http::get('https://example.com'))->toThrow(RuntimeException::class);
});

it('refuses a stray process', function (): void {
    expect(Process::preventingStrayProcesses())->toBeTrue();
});

it('freezes the clock', function (): void {
    $before = now();
    Sleep::for(1)->second();

    expect(now()->equalTo($before))->toBeTrue();
});

it('fakes sleeping and records it', function (): void {
    Sleep::for(1)->second();

    Sleep::assertSleptTimes(1);
});

it('generates different ids', function (): void {
    expect(Str::uuid()->toString())->not->toBe(Str::uuid()->toString())
        ->and(Str::random())->not->toBe(Str::random());
});

it('boots the application of the parallel runner from the committed example environment too', function (): void {
    $runner = new class()
    {
        use RunsInParallel;

        public function __construct()
        {
        }

        public function application(): Application
        {
            return $this->createApplication();
        }
    };
    $current = app();

    try {
        $booted = $runner->application();
    } finally {
        Container::setInstance($current);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($current);
        Model::setConnectionResolver($current->make(ConnectionResolverInterface::class));
        Model::setEventDispatcher($current->make(Dispatcher::class));
    }

    expect($booted->environmentFile())->toBe('.env.example');
});
