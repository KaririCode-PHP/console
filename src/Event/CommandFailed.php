<?php

declare(strict_types=1);

namespace KaririCode\Console\Event;

use KaririCode\Console\ValueObject\TraceId;

/**
 * PSR-14 event: A command threw. The exception is re-thrown after this event and
 * Application converts it into a failed result.
 *
 * Dispatched by EventMiddleware; listeners correlate it with the run's log
 * records and span through `$traceId`.
 *
 *   $dispatcher->dispatch(new CommandFailed(commandName: 'deploy', traceId: TraceId::generate(), error: $exception));
 *
 * Preconditions: dispatched by EventMiddleware before the throwable is
 * re-thrown.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Event\CommandFailed;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * $failed = new CommandFailed('orders:sync', TraceId::generate(), new RuntimeException('Timeout'));
 * $alert = static fn (CommandFailed $e): string => "{$e->commandName}: {$e->error->getMessage()}";
 *
 * assert($alert($failed) === 'orders:sync: Timeout');
 * ```
 *
 * References: ADR-013; SPEC-001 §7.
 *
 * @package KaririCode\Console\Event
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.5.0
 *
 * @api
 */
final readonly class CommandFailed
{
    public function __construct(
        public string $commandName,
        public TraceId $traceId,
        public \Throwable $error,
    ) {}
}
