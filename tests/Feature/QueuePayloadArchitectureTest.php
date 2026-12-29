<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Events\Dispatcher;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Notifications\SendQueuedNotifications;
use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Architecture\QueuePayloadGuard;
use Tests\Support\BroadcastEventExample;
use Tests\Support\Narrow;
use Tests\Support\QueuedAddressExample;
use Tests\Support\QueuedListenerExample;
use Tests\Support\QueuedMailableExample;
use Tests\Support\QueuedModelPayloadExample;
use Tests\Support\QueuedNotificationExample;
use Tests\Support\QueuedPayloadExample;
use Tests\Support\ShippedEventExample;
use Tests\Support\SourceSandbox;

$source = "<?php\nnamespace Tests\\Support;\nfinal class QueuedPayloadExample implements \\Illuminate\\Contracts\\Queue\\ShouldQueue {}\n";
$name = 'Tests.Support.QueuedPayloadExample.payload';
$class = 'O:34:"Tests\Support\QueuedPayloadExample":';
$id = 's:7:"orderId";i:5;';
$reference = 's:9:"reference";s:2:"ab";';

$violations = static function (array $files): array {
    $root = SourceSandbox::create(['app/.gitkeep' => '', ...array_map(Narrow::string(...), Narrow::map($files))]);

    try {
        return new QueuePayloadGuard(new PhpFileInspector(), $root, 'app', 'payloads')->violations();
    } finally {
        SourceSandbox::remove($root);
    }
};

dataset('payloads that a release cannot read', [
    'a queued class without a payload' => [['app/Job.php' => $source], 'has no stored payload'],
    'a payload written before a constructor parameter was added' => [['app/Job.php' => $source, "payloads/{$name}" => $class . '1:{' . $id . '}'], '::$reference is not set by the old payload'],
    'a payload of a class that is gone' => [["payloads/{$name}" => $class . '2:{' . $id . $reference . '}'], 'no queued class has this name'],
    'a payload that is not serialized data' => [['app/Job.php' => $source, "payloads/{$name}" => 'nonsense'], 'the payload'],
    'a payload of another class' => [['app/Job.php' => $source, "payloads/{$name}" => 'O:8:"stdClass":0:{}'], 'does not restore to Tests\Support\QueuedPayloadExample'],
    'an older shape under its own name that lacks a property' => [['app/Job.php' => $source, "payloads/{$name}" => $class . '2:{' . $id . $reference . '}', 'payloads/Tests.Support.QueuedPayloadExample@first.payload' => $class . '1:{' . $reference . '}'], '@first.payload: ' . QueuedPayloadExample::class . '::$orderId'],
]);

it('detects a queued class whose stored payload is missing or no longer readable', function (array $files, string $reason) use ($violations): void {
    $found = $violations($files);

    expect($found)->not->toBe([])
        ->and(implode("\n", $found))->toContain($reason);
})->with('payloads that a release cannot read');

it('accepts a payload that sets every property, and one that lacks a property with a class body default', function () use ($violations, $source, $name, $class, $id, $reference): void {
    $current = serialize(new QueuedPayloadExample(5, 'ab'));

    expect($violations(['app/Job.php' => $source, "payloads/{$name}" => $current]))->toBe([])
        ->and($violations(['app/Job.php' => $source, "payloads/{$name}" => $class . '2:{' . $id . $reference . '}']))->toBe([])
        ->and($violations(['app/Plain.php' => "<?php\nfinal class Plain {}\n"]))->toBe([]);
});

it('wants no payload of an event that broadcasts at once', function () use ($violations): void {
    $source = "<?php\nnamespace Tests\\Support;\nfinal class BroadcastNowEventExample implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcastNow {}\n";

    expect($violations(['app/Event.php' => $source]))->toBe([]);
});

it('restores a stored payload of every queued class of the application', function (): void {
    expect(new QueuePayloadGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app', 'tests/Fixtures/queue-payloads', resolve(Dispatcher::class)->getRawListeners())->violations())->toBe([]);
});

it('restores a job that holds models and collections without asking the database for them', function () use ($violations): void {
    $owner = new User()->forceFill(['id' => 5]);
    $payload = serialize(new QueuedModelPayloadExample($owner, new Collection([$owner])));
    $files = ['app/Job.php' => "<?php\nnamespace Tests\\Support;\nfinal class QueuedModelPayloadExample implements \\Illuminate\\Contracts\\Queue\\ShouldQueue {}\n"];

    expect($payload)->toContain('ModelIdentifier')
        ->and($violations([...$files, 'payloads/Tests.Support.QueuedModelPayloadExample.payload' => $payload]))->toBe([])
        ->and($violations([...$files, 'payloads/Tests.Support.QueuedModelPayloadExample.payload' => str_replace('s:15:"App\Models\User"', 's:15:"App\Models\Gone"', $payload)]))
        ->toBe(['payloads/Tests.Support.QueuedModelPayloadExample.payload: the payload no longer restores: Class "App\Models\Gone" not found']);
});

it('detects a property of a job with models that the old payload does not set', function () use ($violations): void {
    $files = [
        'app/Job.php' => "<?php\nnamespace Tests\\Support;\nfinal class QueuedModelPayloadExample implements \\Illuminate\\Contracts\\Queue\\ShouldQueue {}\n",
        'payloads/Tests.Support.QueuedModelPayloadExample.payload' => 'O:39:"Tests\Support\QueuedModelPayloadExample":0:{}',
    ];

    expect(implode("\n", $violations($files)))->toContain('::$owner is not set by the old payload', '::$watchers is not set');
});

$wrapped = static function (string $short, string $declaration, string $payload, array $listeners = []): array {
    $root = SourceSandbox::create([
        'app/Queued.php' => "<?php\nnamespace Tests\\Support;\n{$declaration}\n",
        "payloads/Tests.Support.{$short}.payload" => $payload,
    ]);

    try {
        return new QueuePayloadGuard(new PhpFileInspector(), $root, 'app', 'payloads', $listeners)->violations();
    } finally {
        SourceSandbox::remove($root);
    }
};
$address = static fn (): QueuedAddressExample => new QueuedAddressExample('Main 1', 'Town');
$shipped = static fn (): ShippedEventExample => new ShippedEventExample(new User()->forceFill(['id' => 5]), $address());
$listens = [ShippedEventExample::class => [QueuedListenerExample::class . '@handle']];
$emptied = static fn (string $payload): string => (string) preg_replace('/O:34:"Tests\\\\Support\\\\QueuedAddressExample":2:\{s:6:"street";s:6:"Main 1";/', 'O:34:"Tests\Support\QueuedAddressExample":1:{', $payload);

$queued = [
    'a listener' => [
        'QueuedListenerExample',
        'final class QueuedListenerExample implements \Illuminate\Contracts\Queue\ShouldQueue {}',
        static fn (): object => new CallQueuedListener(QueuedListenerExample::class, 'handle', [$shipped()]),
        $listens,
    ],
    'a notification' => [
        'QueuedNotificationExample',
        'final class QueuedNotificationExample extends \Illuminate\Notifications\Notification implements \Illuminate\Contracts\Queue\ShouldQueue {}',
        static fn (): object => new SendQueuedNotifications(new Collection([new User()->forceFill(['id' => 5])]), new QueuedNotificationExample($address()), ['mail']),
        [],
    ],
    'a mailable' => [
        'QueuedMailableExample',
        'final class QueuedMailableExample extends \Illuminate\Mail\Mailable implements \Illuminate\Contracts\Queue\ShouldQueue {}',
        static fn (): object => new SendQueuedMailable(new QueuedMailableExample($address())),
        [],
    ],
    'a broadcast event' => [
        'BroadcastEventExample',
        'final class BroadcastEventExample implements \Illuminate\Contracts\Broadcasting\ShouldBroadcast {}',
        static fn (): object => new BroadcastEvent(new BroadcastEventExample($address())),
        [],
    ],
];

it('reads the payload the framework queues around a class', function (string $short, string $declaration, Closure $wrapper, array $listeners) use ($wrapped): void {
    expect($wrapped($short, $declaration, serialize($wrapper()), $listeners))->toBe([]);
})->with($queued);

it('detects a property deep inside the wrapper that the old payload does not set', function (string $short, string $declaration, Closure $wrapper, array $listeners) use ($wrapped, $emptied): void {
    $payload = serialize($wrapper());

    expect($emptied($payload))->not->toBe($payload)
        ->and(implode("\n", $wrapped($short, $declaration, $emptied($payload), $listeners)))->toContain(QueuedAddressExample::class . '::$street is not set by the old payload');
})->with($queued);

it('refuses the bare object where the framework queues a wrapper', function (string $short, string $declaration, object $bare, string $expected, array $listeners = []) use ($wrapped): void {
    expect(implode("\n", $wrapped($short, $declaration, serialize($bare), $listeners)))->toContain('serialize() of ' . $expected);
})->with([
    'a listener' => ['QueuedListenerExample', $queued['a listener'][1], new QueuedListenerExample(), CallQueuedListener::class, $listens],
    'a notification' => ['QueuedNotificationExample', $queued['a notification'][1], new QueuedNotificationExample(new QueuedAddressExample('a', 'b')), SendQueuedNotifications::class],
    'a mailable' => ['QueuedMailableExample', $queued['a mailable'][1], new QueuedMailableExample(new QueuedAddressExample('a', 'b')), SendQueuedMailable::class],
    'a broadcast event' => ['BroadcastEventExample', $queued['a broadcast event'][1], new BroadcastEventExample(new QueuedAddressExample('a', 'b')), BroadcastEvent::class],
]);

it('wants a payload for every event a queued listener listens to', function () use ($wrapped, $queued, $listens): void {
    $payload = serialize($queued['a listener'][2]());
    $more = [...$listens, BroadcastEventExample::class => [[QueuedListenerExample::class, 'handle']]];

    expect($wrapped('QueuedListenerExample', $queued['a listener'][1], $payload, $more))
        ->toBe(['Tests\Support\QueuedListenerExample listens to ' . BroadcastEventExample::class . ' and no stored payload holds that event: commit one as payloads/Tests.Support.QueuedListenerExample@BroadcastEventExample.payload']);
});
