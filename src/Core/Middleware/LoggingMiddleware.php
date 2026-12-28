<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\CommandMiddleware;
use KaririCode\Console\ValueObject\CommandResult;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Structured PSR-3 records for every command run (ARFA 1.3 P5).
 *
 * Records `console.command.start`, then `console.command.finish` (info, or
 * error for a failed result) or `console.command.error` for a throwable,
 * which is passed under the `exception` key as PSR-3 §1.3 requires. Every
 * record carries `command` and `trace_id` (E-021); command arguments are
 * never logged (personal data). What the logger throws is one line on the
 * error output; the command keeps its result or its exception.
 *
 * Preconditions: the logger is a PSR-3 logger.
 *
 * Thread-safety: keeps no state; as safe as the logger.
 *
 * Side effects: writes to the injected logger; re-throws what it receives.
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
 * use KaririCode\Console\Core\Middleware\LoggingMiddleware;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\ValueObject\CommandResult;
 * use KaririCode\Console\ValueObject\TraceId;
 * use Psr\Log\AbstractLogger;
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
 * $logger = new class extends AbstractLogger {
 *     public array $messages = [];
 *
 *     public function log($level, string|\Stringable $message, array $context = []): void
 *     {
 *         $this->messages[] = $message;
 *     }
 * };
 * new LoggingMiddleware($logger)->handle(
 *     $context,
 *     static fn (): CommandResult => CommandResult::success('orders:sync'),
 * );
 *
 * assert($logger->messages === ['console.command.start', 'console.command.finish']);
 * ```
 *
 * References: ADR-010, ADR-013; SPEC-001 §7.
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
final readonly class LoggingMiddleware implements CommandMiddleware
{
    public function __construct(private LoggerInterface $logger) {}

    #[\Override]
    public function handle(CommandContext $context, callable $next): CommandResult
    {
        $correlation = ['command' => $context->commandName, 'trace_id' => $context->traceId->value];

        Telemetry::send(fn() => $this->logger->info('console.command.start', $correlation), $context->output);

        try {
            $result = $next($context);
        } catch (\Throwable $e) {
            Telemetry::send(fn() => $this->logger->error('console.command.error', $correlation + ['exception' => $e]), $context->output);

            throw $e;
        }

        Telemetry::send(fn() => $this->logger->log(
            level: $result->isSuccess() ? LogLevel::INFO : LogLevel::ERROR,
            message: 'console.command.finish',
            context: $correlation + array_filter(
                ['exit_code' => $result->toExitInt(), 'duration_ms' => $result->durationMs, 'error' => $result->errorMessage],
                static fn(mixed $value): bool => $value !== null,
            ),
        ), $context->output);

        return $result;
    }
}
