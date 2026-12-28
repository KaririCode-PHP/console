<?php

declare(strict_types=1);

namespace KaririCode\Console\Event;

use KaririCode\Console\ValueObject\TraceId;

/**
 * PSR-14 event: A command is about to execute.
 *
 * Dispatched by EventMiddleware; listeners correlate it with the run's log
 * records and span through `$traceId`.
 *
 *   $dispatcher->dispatch(new CommandStarted(commandName: 'deploy', traceId: TraceId::generate()));
 *
 * Preconditions: dispatched before the command runs.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Event\CommandStarted;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * $traceId = TraceId::generate();
 * $started = new CommandStarted('orders:sync', $traceId);
 *
 * assert($started->commandName === 'orders:sync' && $started->traceId === $traceId);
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
final readonly class CommandStarted
{
    public function __construct(
        public string $commandName,
        public TraceId $traceId,
    ) {}
}
