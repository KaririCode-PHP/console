<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\CommandMiddleware;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Integration\ObservabilityBridge;
use KaririCode\Console\ValueObject\CommandResult;
use KaririCode\Console\ValueObject\CommandSpan;

/**
 * Records one duration histogram sample and one span per command (P5).
 *
 * Names follow the OpenTelemetry semantic conventions (status:
 * Development): durations in seconds; span named after the canonical
 * command (a documented low-cardinality alternative to the executable
 * name); process.exit.code, process.pid, process.executable.name, and
 * error.type when the exit code is not 0. process.command_args is never
 * collected — the conventions advise against it by default (PII).
 *
 * Register it outermost so the span covers every other middleware. The
 * span carries the run's TraceId, so log records and events correlate.
 * When a Throwable crosses it, process.exit.code is the code Application
 * will return, so give it the application's ExitCodePolicy (ADR-017).
 *
 * Preconditions: none. What a bridge callback throws is one line on the error
 * output; the command keeps its result or its exception.
 *
 * Thread-safety: keeps no state; as safe as the bridge callbacks.
 *
 * Side effects: calls the bridge's histogram and span closures.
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
 * use KaririCode\Console\Core\Middleware\ObservabilityMiddleware;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\Integration\ObservabilityBridge;
 * use KaririCode\Console\ValueObject\CommandResult;
 * use KaririCode\Console\ValueObject\CommandSpan;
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
 * $spans = [];
 * $bridge = new ObservabilityBridge(spanExporter: static function (CommandSpan $span) use (&$spans) {
 *     $spans[] = $span;
 * });
 * new ObservabilityMiddleware($bridge)->handle(
 *     $context,
 *     static fn (): CommandResult => CommandResult::success('orders:sync'),
 * );
 *
 * assert($spans[0]->name === 'orders:sync' && !$spans[0]->isError());
 * ```
 *
 * References: ADR-010; SPEC-001 §7.
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.3.0
 *
 * @api
 */
final readonly class ObservabilityMiddleware implements CommandMiddleware
{
    public const string DURATION_METRIC = 'console.command.duration';

    public function __construct(
        private ObservabilityBridge $observability,
        private ExitCodePolicy $exitCodes = ExitCodePolicy::Conventional,
    ) {}

    #[\Override]
    public function handle(CommandContext $context, callable $next): CommandResult
    {
        $commandName   = $context->command->name;
        $startUnixNano = (int) round(microtime(as_float: true) * 1_000_000.0) * 1_000;
        $startNs       = hrtime(as_number: true);

        try {
            $result = $next($context);
        } catch (\Throwable $e) {
            $this->record(context: $context, startUnixNano: $startUnixNano, elapsedNs: hrtime(as_number: true) - $startNs, attributes: self::attributes(commandName: $commandName, exitCode: $this->exitCodes->forFailure($e)->exitCode(), errorType: $e::class));

            throw $e;
        }

        $errorType = $result->isSuccess() ? null : strtolower($result->exitCode->name);
        $this->record(context: $context, startUnixNano: $startUnixNano, elapsedNs: hrtime(as_number: true) - $startNs, attributes: self::attributes(commandName: $commandName, exitCode: $result->toExitInt(), errorType: $errorType));

        return $result;
    }

    /** @param array<string, int|string> $attributes */
    private function record(CommandContext $context, int $startUnixNano, int $elapsedNs, array $attributes): void
    {
        Telemetry::send(fn() => $this->observability->recordHistogram(name: self::DURATION_METRIC, value: $elapsedNs / 1_000_000_000, attributes: $attributes), $context->output);

        Telemetry::send(fn() => $this->observability->exportSpan(new CommandSpan(
            name: $context->command->name,
            traceId: $context->traceId,
            spanId: self::newSpanId(),
            startUnixNano: $startUnixNano,
            endUnixNano: $startUnixNano + $elapsedNs,
            attributes: $attributes + [
                'process.executable.name' => self::executableName(),
                'process.pid' => (int) getmypid(),
            ],
        )), $context->output);
    }

    /** W3C span-id: 8 random bytes, never all zeros. */
    private static function newSpanId(): string
    {
        do {
            $hex = bin2hex(random_bytes(8));
        } while ($hex === str_repeat('0', 16));

        return $hex;
    }

    /**
     * Low-cardinality attributes shared by the metric and the span.
     *
     * @return array<string, int|string>
     */
    private static function attributes(string $commandName, int $exitCode, ?string $errorType): array
    {
        $attributes = ['console.command.name' => $commandName, 'process.exit.code' => $exitCode];

        if ($errorType !== null) {
            $attributes['error.type'] = $errorType;
        }

        return $attributes;
    }

    /**
     * @psalm-suppress RedundantCondition Psalm evaluates PHP_BINARY for its own
     *                 process; at runtime it is '' on some SAPIs.
     */
    private static function executableName(): string
    {
        return basename(PHP_BINARY) ?: 'php';
    }
}
