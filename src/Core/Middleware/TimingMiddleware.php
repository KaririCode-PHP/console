<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\CommandMiddleware;
use KaririCode\Console\ValueObject\CommandResult;

/**
 * Wraps command execution in an hrtime() bracket and injects durationMs.
 *
 * It measures everything inside its position in the pipeline. Registered
 * innermost (as ConsoleServiceProvider does), that is Command::execute()
 * alone, so every outer layer — logs, events, metrics — sees the same
 * execute-only duration instead of Application's run()-wide estimate.
 *
 *   $application->addMiddleware(new TimingMiddleware()); // last added = innermost
 *
 * Preconditions: place it innermost to time the command without the other
 * layers.
 *
 * Thread-safety: keeps no state.
 *
 * Side effects: none.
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
 * use KaririCode\Console\Core\Middleware\TimingMiddleware;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\ValueObject\CommandResult;
 * use KaririCode\Console\ValueObject\TraceId;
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
 * $result = new TimingMiddleware()->handle(
 *     $context,
 *     static fn (): CommandResult => CommandResult::success('orders:sync'),
 * );
 *
 * assert($result->isSuccess() && $result->durationMs > 0.0);
 * ```
 *
 * References: ADR-005; SPEC-001 §7.
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
final readonly class TimingMiddleware implements CommandMiddleware
{
    #[\Override]
    public function handle(CommandContext $context, callable $next): CommandResult
    {
        $startNs = hrtime(as_number: true);

        $result = $next($context);

        $durationMs = (hrtime(as_number: true) - $startNs) / 1_000_000;

        return new CommandResult(
            exitCode: $result->exitCode,
            commandName: $result->commandName,
            errorMessage: $result->errorMessage,
            durationMs: $durationMs,
        );
    }
}
