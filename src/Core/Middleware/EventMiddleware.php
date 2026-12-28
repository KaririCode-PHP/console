<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\CommandMiddleware;
use KaririCode\Console\Event\CommandFailed;
use KaririCode\Console\Event\CommandFinished;
use KaririCode\Console\Event\CommandStarted;
use KaririCode\Console\ValueObject\CommandResult;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Publishes the command lifecycle as PSR-14 events: CommandStarted, then
 * CommandFinished for any result or CommandFailed for a throwable, which is
 * re-thrown untouched so Application still converts it. What a listener
 * throws is one line on the error output: it neither stops the command nor
 * changes its result. A middleware can refuse a command.
 *
 * Preconditions: the dispatcher is a PSR-14 dispatcher.
 *
 * Thread-safety: keeps no state; as safe as the dispatcher.
 *
 * Side effects: dispatches events, so listeners run synchronously here.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\ConcreteCommandContext;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Middleware\EventMiddleware;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\Event\CommandFinished;
 * use KaririCode\Console\Event\CommandStarted;
 * use KaririCode\Console\ValueObject\CommandResult;
 * use KaririCode\Console\ValueObject\TraceId;
 * use Psr\EventDispatcher\EventDispatcherInterface;
 *
 * $command = new class implements Command {
 *     public string $name = 'orders:sync';
 *     public string $description = 'Sends new orders to the warehouse';
 *
 *     public function configure(InputDefinition $definition): void {}
 *
 *     public function execute(Input $input, Output $output): ExitCode
 *     {
 *         return ExitCode::Success;
 *     }
 * };
 * $context = new ConcreteCommandContext(
 *     'orders:sync', new ArrayInput(), new NullOutput(), $command, TraceId::generate(),
 * );
 *
 * $events = new class implements EventDispatcherInterface {
 *     public array $seen = [];
 *
 *     public function dispatch(object $event): object
 *     {
 *         return $this->seen[] = $event;
 *     }
 * };
 * new EventMiddleware($events)->handle(
 *     $context,
 *     static fn (): CommandResult => CommandResult::success('orders:sync'),
 * );
 *
 * assert($events->seen[0] instanceof CommandStarted && $events->seen[1] instanceof CommandFinished);
 * ```
 *
 * References: ADR-010, ADR-013; SPEC-001 §7.
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.3.0
 *
 * @api
 */
final readonly class EventMiddleware implements CommandMiddleware
{
    public function __construct(private EventDispatcherInterface $events) {}

    #[\Override]
    public function handle(CommandContext $context, callable $next): CommandResult
    {
        Telemetry::send(fn() => $this->events->dispatch(new CommandStarted(commandName: $context->commandName, traceId: $context->traceId)), $context->output);

        try {
            $result = $next($context);
        } catch (\Throwable $e) {
            Telemetry::send(fn() => $this->events->dispatch(new CommandFailed(commandName: $context->commandName, traceId: $context->traceId, error: $e)), $context->output);

            throw $e;
        }

        Telemetry::send(fn() => $this->events->dispatch(new CommandFinished(result: $result, traceId: $context->traceId)), $context->output);

        return $result;
    }
}
