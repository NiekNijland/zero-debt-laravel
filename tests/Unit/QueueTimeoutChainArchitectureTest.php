<?php

declare(strict_types=1);

use Tests\Support\Architecture\PhpFileInspector;
use Tests\Support\Architecture\QueueTimeoutChainGuard;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$head = "<?php\nnamespace App;\nuse Illuminate\\Contracts\\Queue\\ShouldBeUnique;\nuse Illuminate\\Contracts\\Queue\\ShouldQueue;\n";
$connections = ['sync' => ['driver' => 'sync'], 'database' => ['driver' => 'database', 'worker_timeout' => 60, 'retry_after' => 90], 'redis' => ['driver' => 'redis', 'worker_timeout' => 120, 'retry_after' => 180]];
$guard = static fn (array $connections = []): QueueTimeoutChainGuard => new QueueTimeoutChainGuard(new PhpFileInspector(), dirname(__DIR__, 2), 'app', $connections);

dataset('queued classes that break the chain', [
    'a timeout as long as the lowest worker' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 60; }\n", 'below the lowest worker timeout of 60'],
    'a timeout above every worker' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 900; }\n", 'a $timeout of 900 seconds'],
    'a timeout of zero' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 0; }\n", 'must be above 0'],
    'the attribute form' => [$head . "#[\\Illuminate\\Queue\\Attributes\\Timeout(75)]\nfinal class ExportJob implements ShouldQueue {}\n", 'a $timeout of 75 seconds'],
    'a parent that holds the timeout' => [$head . "abstract class BaseJob implements ShouldQueue { public int \$timeout = 75; }\nfinal class ExportJob extends BaseJob {}\n", 'App\\ExportJob has a $timeout of 75'],
    'a promoted parameter, which any caller can raise' => [$head . "final class ExportJob implements ShouldQueue { public function __construct(public int \$timeout = 30) {} }\n", 'sets $timeout while the job is built or runs'],
    'a timeout raised in the constructor' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; public function __construct() { \$this->timeout = 900; } }\n", 'sets $timeout while'],
    'a timeout set only in the constructor' => [$head . "final class ExportJob implements ShouldQueue { public function __construct() { \$this->timeout = 900; } }\n", 'sets $timeout while'],
    'a timeout raised by a parent' => [$head . "abstract class BaseJob implements ShouldQueue { public int \$timeout = 30; public function handle(): void { \$this->timeout += 900; } }\nfinal class ExportJob extends BaseJob {}\n", 'App\\ExportJob sets $timeout while'],
    'a timeout raised by a trait' => [$head . "trait Slow { public function slow(): void { \$this->timeout = 900; } }\nfinal class ExportJob implements ShouldQueue { use Slow; public int \$timeout = 30; }\n", 'sets $timeout while'],
    'a lock shortened in the constructor' => [$head . "final class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; public int \$uniqueFor = 60; public function __construct() { \$this->uniqueFor = 1; } }\n", 'sets $uniqueFor while'],
    'a constant in place of a number' => [$head . "final class ExportJob implements ShouldQueue { public const int LIMIT = 30; public int \$timeout = self::LIMIT; }\n", 'not a literal whole number'],
    'a timeout raised by the caller' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\nfunction a(): void { \$job = new ExportJob(); \$job->timeout = 900; dispatch(\$job); }\n", 'ExportJob is given a $timeout from outside'],
    'a timeout raised on a typed parameter' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\nfunction a(ExportJob \$job): void { \$job->timeout = 900; }\n", 'ExportJob is given a $timeout from outside'],
    'a timeout raised at construction' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\n(new ExportJob())->timeout = 900;\n", 'ExportJob is given a $timeout from outside'],
    'a lock changed by the caller' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\nfunction a(ExportJob \$job): void { \$job->uniqueFor += 1; }\n", 'ExportJob is given a $uniqueFor from outside'],
    'a timeout set on an object the source does not name' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\nfunction a(\$job): void { \$job->timeout = 900; }\n", 'an object the source does not name is given a $timeout'],
    'a broadcast event slower than the worker' => [$head . "final class Shipped implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcast { public int \$timeout = 900; }\n", 'below the lowest worker timeout'],
    'a unique job without uniqueFor' => [$head . "final class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; }\n", 'unique without a $uniqueFor'],
    'a unique lock shorter than the work' => [$head . "final class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; public int \$uniqueFor = 30; }\n", 'unique without a $uniqueFor'],
]);

it('detects a queued class outside the chain of timeouts', function (string $source, string $reason) use ($guard, $connections): void {
    $violations = $guard($connections)->inSource($source);

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain($reason);
})->with('queued classes that break the chain');

it('asks no worker timeout of a connection that no worker reads', function (string $driver) use ($guard): void {
    expect($guard([$driver => ['driver' => $driver]])->inSource("<?php\n"))->toBe([]);
})->with(['sync', 'null', 'deferred', 'background', 'failover']);

dataset('connections that break the chain', [
    'no worker timeout' => [['database' => ['driver' => 'database', 'retry_after' => 90]], 'needs a whole number for worker_timeout'],
    'a string from the environment' => [['database' => ['driver' => 'database', 'worker_timeout' => '60', 'retry_after' => 90]], 'needs a whole number'],
    'a worker that outlives retry_after' => [['redis' => ['driver' => 'redis', 'worker_timeout' => 90, 'retry_after' => 90]], 'is not below its retry_after of 90'],
]);

it('detects a connection that redelivers a running job', function (array $given, string $reason) use ($guard): void {
    $violations = $guard($given)->inSource("<?php\n");

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toContain($reason);
})->with('connections that break the chain');

dataset('queued classes inside the chain and near misses', [
    'a short job' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 59; }\n"],
    'a unique job with a long lock' => [$head . "final class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; public int \$uniqueFor = 3600; }\n"],
    'a unique lock from a method' => [$head . "final class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; public function uniqueFor(): int { return 3600; } }\n"],
    'a unique lock from an attribute' => [$head . "#[\\Illuminate\\Queue\\Attributes\\UniqueFor(3600)]\nfinal class ExportJob implements ShouldQueue, ShouldBeUnique { public int \$timeout = 30; }\n"],
    'a class that is not queued' => [$head . "final class Plain { public int \$timeout = 900; }\n"],
    'a constructor that sets something else' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; public function __construct() { \$this->queue = 'x'; \$other = new \\stdClass(); \$other->timeout = 900; } }\n"],
    'an event that broadcasts at once' => [$head . "final class Shipped implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcastNow { public int \$timeout = 900; }\n"],
    'a timeout of something that is not queued' => [$head . "final class ExportJob implements ShouldQueue { public int \$timeout = 30; }\nfinal class Options {}\nfunction a(Options \$options): void { \$options->timeout = 900; \$other = new \\stdClass(); \$other->timeout = 1; }\n"],
    'a queued class that leaves the timeout to the limits guard' => [$head . "final class ExportJob implements ShouldQueue {}\n"],
]);

it('accepts a queued class inside the chain, and the near misses', function (string $source) use ($guard, $connections): void {
    expect($guard($connections)->inSource($source))->toBe([]);
})->with('queued classes inside the chain and near misses');

it('reads a tree under a dot directory and names the file relative to the root', function () use ($head, $connections): void {
    $root = SourceSandbox::create(['app/Job.php' => $head . "final class Job implements ShouldQueue { public int \$timeout = 600; }\n"], prefix: '.checkout-');

    try {
        $violations = new QueueTimeoutChainGuard(new PhpFileInspector(), $root, 'app', $connections)->violations();
    } finally {
        SourceSandbox::remove($root);
    }

    expect($violations)->toHaveCount(1)
        ->and($violations[0])->toStartWith('app/Job.php: App\\Job has a $timeout of 600');
});

it('keeps the timeouts of the queued classes and of the queue connections in order', function (): void {
    $root = dirname(__DIR__, 2);
    $connections = Narrow::map(Narrow::map(require $root . '/config/queue.php')['connections'] ?? []);

    expect($connections)->toHaveKey('database')
        ->and(new QueueTimeoutChainGuard(new PhpFileInspector(), $root, 'app', $connections)->violations())->toBe([]);
});
