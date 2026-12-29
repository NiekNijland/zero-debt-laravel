<?php

declare(strict_types=1);

use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Architecture\QueueCallGuard;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Support\\Facades\\Mail;\nuse Illuminate\\Support\\Facades\\Queue;\nuse Illuminate\\Support\\Facades\\Bus;\nuse Illuminate\\Contracts\\Mail\\Mailer;\nuse Illuminate\\Mail\\Mailable;\n"
    . "final class Receipt extends Mailable {}\nfinal class Queued extends Mailable implements \\Illuminate\\Contracts\\Queue\\ShouldQueue {}\nfinal class Work {}\n";
$guard = static fn (): QueueCallGuard => new QueueCallGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app');

dataset('objects queued around the guards', [
    'a mailable queued through the facade' => ["Mail::queue(new Receipt());\n", 'App\Receipt is queued here'],
    'a mailable queued after naming the recipient' => ["Mail::to('a@b.c')->cc('d@e.f')->queue(new Receipt());\n", 'App\Receipt'],
    'a mailable sent later' => ["Mail::to('a@b.c')->later(now(), new Receipt());\n", 'App\Receipt'],
    'a mailable queued on a named queue' => ["Mail::queueOn('mail', new Receipt());\nMail::laterOn('mail', 5, new Receipt());\n", 'App\Receipt'],
    'a mailable kept in a variable' => ["function a(): void { \$mail = new Receipt(); Mail::to('a@b.c')->queue(\$mail); }\n", 'App\Receipt'],
    'a mailable configured at the call' => ["function a(): void { Mail::to('a@b.c')->queue((new Receipt())->locale('nl')); }\n", 'App\Receipt'],
    'a typed parameter' => ["function a(Receipt \$mail): void { Mail::to('a@b.c')->queue(\$mail); }\n", 'App\Receipt'],
    'a pending mail kept in a variable' => ["function a(): void { \$pending = Mail::to('a@b.c'); \$pending->queue(new Receipt()); }\n", 'App\Receipt'],
    'an injected mailer' => ["function a(Mailer \$mailer): void { \$mailer->queue(new Receipt()); }\n", 'App\Receipt'],
    'the mailable queueing itself' => ["function a(): void { (new Receipt())->queue(app('queue')); }\n", 'App\Receipt'],
    'a pushed job without the contract' => ["Queue::push(new Work());\nQueue::connection('database')->later(5, new Work());\n", 'App\Work'],
    'several jobs at once' => ["Queue::bulk([new Work()]);\n", 'App\Work'],
    'a bus dispatch to the queue' => ["Bus::dispatchToQueue(new Work());\n", 'App\Work'],
    'an object the source does not name' => ["function a(\$mail): void { Mail::to('a@b.c')->queue(\$mail); }\n", 'does not name'],
    'an object from a factory' => ["function a(): void { Mail::queue(Receipts::make()); }\n", 'does not name'],
]);

it('detects an object queued without ShouldQueue', function (string $source, string $reason) use ($guard, $head): void {
    expect(implode("\n", $guard()->inSource($head . $source)))->toContain($reason);
})->with('objects queued around the guards');

dataset('queue calls the guards see', [
    'a queued mailable' => ["Mail::to('a@b.c')->queue(new Queued());\nMail::queue(new Queued());\n"],
    'a sent mailable, which runs now' => ["Mail::to('a@b.c')->send(new Receipt());\n"],
    'the queue method of something else' => ["function a(\$printer): void { \$printer->queue(new Work()); \$this->later(1, new Work()); }\n"],
    'a job named as a string' => ["Queue::push('App\\\\Legacy@run');\n"],
    'queue calls without an object' => ["Queue::size();\nQueue::pause('default');\n"],
]);

it('accepts queued classes and calls that queue nothing', function (string $source) use ($guard, $head): void {
    expect($guard()->inSource($head . $source))->toBe([]);
})->with('queue calls the guards see');

it('reads a tree under a dot directory and names the file relative to the root', function () use ($head): void {
    $root = SourceSandbox::create(['app/Send.php' => $head . "Mail::queue(new Receipt());\n"], prefix: '.checkout-');

    try {
        $violations = new QueueCallGuard(new PhpFileInspector(), $root, 'app')->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Send.php:11: App\Receipt');
});

it('queues nothing around the guards in the application', function (): void {
    expect(new QueueCallGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app')->violations())->toBe([]);
});
