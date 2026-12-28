<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;

final readonly class QueueTimeoutChainGuard
{
    private const array LIMITS = ['timeout', 'uniqueFor'];

    private const array UNIQUE = [ShouldBeUnique::class, ShouldBeUniqueUntilProcessing::class];

    private const array WITHOUT_RETRY = ['sync', 'null', 'deferred', 'background', 'failover'];

    /**
     * @param array<array-key, mixed> $connections the queue connections of the config, by name
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
        private array $connections,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $sources = [];

        foreach ($this->inspector->phpFiles($this->root . '/' . $this->source) as $file) {
            $sources[mb_substr($file, mb_strlen($this->root) + 1)] = (string) file_get_contents($file);
        }

        return $this->check($sources);
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        return $this->check(['' => $source]);
    }

    /**
     * @param array<string, string> $sources
     * @return list<string>
     */
    private function check(array $sources): array
    {
        [$violations, $worker] = $this->chainOfConnections();
        $graph = ClassGraph::of($sources);

        foreach ($graph->concreteClasses() as $class) {
            if (! $graph->isQueued($class)) {
                continue;
            }

            $prefix = ($class['path'] === '' ? '' : $class['path'] . ': ') . $class['name'];
            $timeout = $graph->number($class, 'timeout', 'Timeout');

            foreach (self::LIMITS as $property) {
                if ($graph->assigns($class, $property)) {
                    $violations[] = $prefix . ' sets $' . $property . ' while the job is built or runs: declare the number at the property, so the chain can be checked';
                }
            }

            if ($graph->assigns($class, 'timeout')) {
                continue;
            }

            if ($timeout === null && ($graph->property($class, 'timeout') !== null || $graph->hasAttribute($class, 'Timeout'))) {
                $violations[] = $prefix . ' has a $timeout that is not a literal whole number: write the number at the declaration, so the chain can be checked';
            } elseif ($timeout !== null && $worker !== null && ($timeout <= 0 || $timeout >= $worker)) {
                $violations[] = $prefix . ' has a $timeout of ' . $timeout . ' seconds, which must be above 0 and below the lowest worker timeout of ' . $worker . ' seconds: shorten the work, or raise worker_timeout and retry_after together';
            }

            if ($graph->reaches($class, self::UNIQUE) === null) {
                continue;
            }

            $uniqueFor = $graph->number($class, 'uniqueFor', 'UniqueFor');

            if ($graph->hasMethod($class, 'uniqueFor', callable: true)) {
                continue;
            }

            if ($uniqueFor === null || $uniqueFor <= ($timeout ?? 0)) {
                $violations[] = $prefix . ' is unique without a $uniqueFor longer than its timeout: declare public int $uniqueFor = <seconds> longer than the job can wait and run, or a lost job keeps its lock';
            }
        }

        return [...$violations, ...$this->callerViolations($sources, $graph)];
    }

    /**
     * @param array<string, string> $sources
     * @return list<string>
     */
    private function callerViolations(array $sources, ClassGraph $graph): array
    {
        $queued = array_column(array_filter($graph->concreteClasses(), $graph->isQueued(...)), 'name');
        $violations = [];

        foreach ($sources as $path => $source) {
            foreach (FunctionBodyReader::scoped(PhpSource::resolved($source)) as [$node, $function]) {
                if (! $node instanceof Assign && ! $node instanceof AssignOp && ! $node instanceof AssignRef) {
                    continue;
                }

                $target = $node->var;

                if (! $target instanceof PropertyFetch || ! $target->name instanceof Identifier || ! in_array($target->name->toString(), self::LIMITS, true)
                    || ($target->var instanceof Variable && $target->var->name === 'this')) {
                    continue;
                }

                $classes = ObjectClassReader::of($target->var, $function);
                $given = $classes === null ? ['an object the source does not name'] : array_values(array_filter(
                    $classes,
                    static fn (string $class): bool => in_array($class, $queued, true) || is_a($class, ShouldQueue::class, true),
                ));

                foreach ($given as $class) {
                    $violations[] = ($path === '' ? '' : $path . ':') . $node->getStartLine() . ': ' . $class . ' is given a $' . $target->name->toString() . ' from outside: declare the number at the property of the queued class';
                }
            }
        }

        return $violations;
    }

    /**
     * @return array{list<string>, int|null} the violations of the connections, and the lowest worker timeout
     */
    private function chainOfConnections(): array
    {
        $violations = [];
        $lowest = null;

        foreach ($this->connections as $name => $connection) {
            $connection = is_array($connection) ? $connection : [];

            if (in_array($connection['driver'] ?? null, self::WITHOUT_RETRY, true)) {
                continue;
            }

            $worker = $connection['worker_timeout'] ?? null;
            $retry = $connection['retry_after'] ?? null;

            if (! is_int($worker) || ! is_int($retry)) {
                $violations[] = 'the queue connection ' . $name . ' needs a whole number for worker_timeout (the --timeout of its workers) and for retry_after';

                continue;
            }

            if ($worker >= $retry) {
                $violations[] = 'the queue connection ' . $name . ' has a worker_timeout of ' . $worker . ' that is not below its retry_after of ' . $retry . ': a second worker would take a job that still runs';
            }

            $lowest = min($worker, $lowest ?? $worker);
        }

        return [$violations, $lowest];
    }
}
