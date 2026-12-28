<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use Closure;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer as MailerContract;
use Illuminate\Contracts\Mail\MailQueue;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\PendingMail;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;

final readonly class QueueCallGuard
{
    private const array MAIL = [Mail::class, 'Mail'];

    private const array QUEUE = [Queue::class, 'Queue'];

    private const array BUS = [Bus::class, 'Bus'];

    private const array MAIL_TYPES = [MailerContract::class, Mailer::class, MailQueue::class, MailFactory::class, MailManager::class, PendingMail::class];

    private const array QUEUE_TYPES = [QueueContract::class, QueueFactory::class, QueueManager::class];

    /** @var array<string, int> the position of the queued object among the arguments */
    private const array MAIL_CALLS = ['queue' => 0, 'later' => 1, 'queueon' => 1, 'onqueue' => 1, 'lateron' => 2];

    /** @var array<string, int> */
    private const array QUEUE_CALLS = ['push' => 0, 'bulk' => 0, 'later' => 1, 'pushon' => 1, 'lateron' => 2];

    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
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
        $graph = ClassGraph::of($sources);
        $declared = [];

        foreach ($graph->concreteClasses() as $class) {
            $declared[$class['name']] = [
                'queued' => $graph->reaches($class, [ShouldQueue::class]) !== null,
                'mailable' => $graph->reaches($class, [Mailable::class]) !== null,
            ];
        }

        $violations = [];

        foreach ($sources as $path => $source) {
            $tree = PhpSource::resolved($source);
            $mail = TypedReceivers::in($tree, self::MAIL_TYPES, ['mailer', 'mail.manager'], fn (Expr $value, Closure $holds): bool => $this->rooted($value, self::MAIL, $holds));
            $queue = TypedReceivers::in($tree, self::QUEUE_TYPES, ['queue', 'queue.connection']);

            foreach (FunctionBodyReader::scoped($tree) as [$node, $function]) {
                foreach ($this->queued($node, $function, $mail, $queue, $declared) as $object) {
                    $where = ($path === '' ? '' : $path . ':') . $node->getStartLine() . ': ';

                    foreach ($this->problems($object, $function, $declared) as $problem) {
                        $violations[] = $where . $problem;
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * @param array<string, array{queued: bool, mailable: bool}> $declared
     * @return list<Expr> the objects the node puts on a queue
     */
    private function queued(Node $node, ?FunctionLike $function, TypedReceivers $mail, TypedReceivers $queue, array $declared): array
    {
        if (! ($node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall) || ! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return [];
        }

        $method = $node->name->toLowerString();
        $arguments = array_map(static fn (Arg $argument): Expr => $argument->value, array_values($node->getArgs()));
        $receiver = $node instanceof StaticCall ? null : $node->var;
        $on = static fn (array $facades, TypedReceivers $typed): bool => $receiver instanceof Expr
            ? $typed->holds($receiver)
            : $node->class instanceof Name && in_array($node->class->toString(), $facades, true);

        $position = match (true) {
            isset(self::MAIL_CALLS[$method]) && ($on(self::MAIL, $mail) || ($receiver instanceof Expr && $this->rooted($receiver, self::MAIL, $mail->holds(...)))) => self::MAIL_CALLS[$method],
            isset(self::QUEUE_CALLS[$method]) && ($on(self::QUEUE, $queue) || ($receiver instanceof Expr && $this->rooted($receiver, self::QUEUE, $queue->holds(...)))) => self::QUEUE_CALLS[$method],
            $method === 'dispatchtoqueue' && $node instanceof StaticCall && $node->class instanceof Name && in_array($node->class->toString(), self::BUS, true) => 0,
            default => null,
        };

        if ($position === null) {
            $classes = $receiver instanceof Expr && in_array($method, ['queue', 'later'], true) ? ObjectClassReader::of($receiver, $function) : null;
            $itself = array_any($classes ?? [], static fn (string $class): bool => ($declared[$class]['mailable'] ?? is_a($class, Mailable::class, true)));

            return $itself && $receiver instanceof Expr ? [$receiver] : [];
        }

        $object = $arguments[$position] ?? null;

        if ($object instanceof Array_ && $method === 'bulk') {
            return array_values(array_map(static fn (ArrayItem $item): Expr => $item->value, $object->items));
        }

        return $object === null || $object instanceof String_ ? [] : [$object];
    }

    /**
     * @param list<string> $facades
     * @param Closure(Expr): bool $holds
     * @return bool whether the chain of calls starts at the facade or at a value that holds the service
     */
    private function rooted(Expr $value, array $facades, Closure $holds): bool
    {
        while ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            if ($holds($value)) {
                return true;
            }

            $value = $value->var;
        }

        return $holds($value) || ($value instanceof StaticCall && $value->class instanceof Name && in_array($value->class->toString(), $facades, true));
    }

    /**
     * @param array<string, array{queued: bool, mailable: bool}> $declared
     * @return list<string>
     */
    private function problems(Expr $object, ?FunctionLike $function, array $declared): array
    {
        $classes = ObjectClassReader::of($object, $function);

        if ($classes === null) {
            return ['an object the source does not name is queued here: pass new <Class>(...) or a typed parameter, so the class can be checked'];
        }

        return array_values(array_map(
            static fn (string $class): string => $class . ' is queued here and does not implement ShouldQueue, so no guard reads its timeout or its stored payload: implement ShouldQueue',
            array_filter($classes, static fn (string $class): bool => ! ($declared[$class]['queued'] ?? is_a($class, ShouldQueue::class, true))),
        ));
    }
}
