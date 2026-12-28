<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

use KaririCode\Console\Contract\Output;
use KaririCode\Console\Core\Formatter\AnsiFormatter;

/**
 * Calls the logger, the event dispatcher or the callback that the telemetry
 * of a run goes to, and keeps its failure apart from the command: the run
 * keeps its exit code or its exception, and the error output names what
 * failed, so a log that nobody writes any more does not go unnoticed.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: runs the closure; when it throws, writes one line on the
 * error output.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Middleware\Telemetry;
 * use KaririCode\Console\Core\Output\BufferedOutput;
 *
 * $output = new BufferedOutput();
 * Telemetry::send(static fn () => throw new RuntimeException('Disk full'), $output);
 *
 * assert($output->fetch() === "Telemetry failed: RuntimeException: Disk full\n");
 * ```
 *
 * References: ADR-010, ADR-013; SPEC-001 §7; OpenTelemetry Specification,
 * "Error handling in OpenTelemetry".
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   7.1.0
 *
 * @internal
 */
final class Telemetry
{
    /** @param \Closure(): mixed $call */
    public static function send(\Closure $call, Output $output): void
    {
        try {
            $call();
        } catch (\Throwable $failure) {
            self::report($failure, $output);
        }
    }

    private static function report(\Throwable $failure, Output $output): void
    {
        try {
            $output->errorOutput->writeln('<comment>' . AnsiFormatter::escape('Telemetry failed: ' . $failure::class . ': ' . $failure->getMessage()) . '</comment>');
        } catch (\Throwable) {
            // The error output cannot be written either; the result of the command still stands
        }
    }
}
