<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Closure;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\SendQueuedNotifications;
use ReflectionClass;
use Tests\Support\Globs;
use Tests\Support\StoredRowsConnection;
use Throwable;
use UnitEnum;

final readonly class QueuePayloadGuard
{
    /**
     * @param array<array-key, mixed> $listeners the raw listeners of the event dispatcher, by event
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
        private string $payloadFolder,
        private array $listeners = [],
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

        $graph = ClassGraph::of($sources);
        $queued = [];

        foreach ($graph->concreteClasses() as $class) {
            if ($graph->isQueued($class)) {
                $queued[str_replace('\\', '.', $class['name'])] = $class['name'];
            }
        }

        $violations = [];
        $held = [];

        foreach (Globs::of($this->root . '/' . $this->payloadFolder . '/*.payload') as $file) {
            $key = explode('@', basename($file, '.payload'))[0];
            $path = $this->payloadFolder . '/' . basename($file);

            if (! isset($queued[$key])) {
                $violations[] = $path . ': no queued class has this name: a payload of a renamed or removed class may still be on the queue, so keep the old name as an alias for one release, then delete the payload';

                continue;
            }

            [$found, $event] = $this->restoreViolations($path, (string) file_get_contents($file), $queued[$key]);
            $violations = [...$violations, ...$found];
            $held[$key][] = $event;
        }

        foreach ($queued as $key => $name) {
            if (! isset($held[$key])) {
                $violations[] = $name . ' has no stored payload: commit serialize() of one instance, as the framework queues it, as ' . $this->payloadFolder . '/' . $key . '.payload';

                continue;
            }

            foreach ($this->events($name) as $event) {
                if ((class_exists($event) || interface_exists($event)) && array_all($held[$key], static fn (?object $stored): bool => ! $stored instanceof $event)) {
                    $violations[] = $name . ' listens to ' . $event . ' and no stored payload holds that event: commit one as ' . $this->payloadFolder . '/' . $key . '@' . class_basename($event) . '.payload';
                }
            }
        }

        sort($violations);

        return $violations;
    }

    /**
     * @return list<string> the events the class is registered to listen to
     */
    private function events(string $class): array
    {
        $events = [];

        foreach ($this->listeners as $event => $listeners) {
            foreach (is_array($listeners) ? $listeners : [$listeners] as $listener) {
                $target = is_array($listener) ? ($listener[0] ?? null) : $listener;

                if (is_string($target) && explode('@', $target)[0] === $class) {
                    $events[] = (string) $event;
                }
            }
        }

        return $events;
    }

    /**
     * @return string the class the framework serializes when it queues this one
     */
    private function wrapper(string $class): string
    {
        return match (true) {
            $this->events($class) !== [] => CallQueuedListener::class,
            is_a($class, Notification::class, true) => SendQueuedNotifications::class,
            is_a($class, Mailable::class, true) => SendQueuedMailable::class,
            is_a($class, ShouldBroadcast::class, true) => BroadcastEvent::class,
            default => $class,
        };
    }

    /**
     * @return array{list<string>, object|null} the violations of one payload, and the event a listener payload holds
     */
    private function restoreViolations(string $path, string $payload, string $class): array
    {
        if (! class_exists($class)) {
            return [[$path . ': the class ' . $class . ' cannot be loaded'], null];
        }

        $resolver = Model::getConnectionResolver();
        Model::setConnectionResolver(new StoredRowsConnection());

        try {
            $restored = unserialize($payload);
        } catch (Throwable $throwable) {
            return [[$path . ': the payload no longer restores: ' . $throwable->getMessage()], null];
        } finally {
            $resolver === null ? Model::unsetConnectionResolver() : Model::setConnectionResolver($resolver);
        }

        $wrapper = $this->wrapper($class);

        if (! is_object($restored) || $restored::class !== $wrapper) {
            return [[$path . ': the payload does not restore to ' . $wrapper . ($wrapper === $class ? '' : ': the framework queues ' . $class . ' inside it, so store serialize() of ' . $wrapper)], null];
        }

        $inner = match ($wrapper) {
            CallQueuedListener::class => $restored instanceof CallQueuedListener && $restored->class === $class,
            SendQueuedNotifications::class => $restored instanceof SendQueuedNotifications && $restored->notification instanceof $class,
            SendQueuedMailable::class => $restored instanceof SendQueuedMailable && $restored->mailable instanceof $class,
            BroadcastEvent::class => $restored instanceof BroadcastEvent && $restored->event instanceof $class,
            default => true,
        };

        if (! $inner) {
            return [[$path . ': the payload does not hold ' . $class], null];
        }

        $event = $restored instanceof CallQueuedListener && is_object($restored->data[0] ?? null) ? $restored->data[0] : null;

        return [$this->unsetViolations($path, $restored), $event];
    }

    /**
     * @return list<string>
     */
    private function unsetViolations(string $path, object $restored): array
    {
        $violations = [];
        $seen = [];
        $queue = [$restored];

        while ($queue !== []) {
            $value = array_shift($queue);

            if (is_array($value)) {
                array_push($queue, ...array_values($value));

                continue;
            }

            if (! is_object($value) || $value instanceof Model || $value instanceof UnitEnum || $value instanceof Closure || isset($seen[spl_object_id($value)])) {
                continue;
            }

            $seen[spl_object_id($value)] = true;
            $values = (array) $value;
            array_push($queue, ...array_values($values));
            $file = (string) new ReflectionClass($value)->getFileName();

            if ($file === '' || str_contains($file, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $set = array_map(static fn (string|int $key): string => (string) preg_replace('/^\0[^\0]+\0/', '', (string) $key), array_keys($values));

            foreach (DeclaredPropertyReader::of($value::class) as $property) {
                if (! in_array($property['name'], $set, true)) {
                    $violations[] = $path . ': ' . $value::class . '::$' . $property['name'] . ' is not set by the old payload: declare a new property in the class body with a default, never as a constructor parameter';
                }
            }
        }

        return array_values(array_unique($violations));
    }
}
