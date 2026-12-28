<?php

declare(strict_types=1);

namespace KaririCode\Console\Event;

use KaririCode\Console\ValueObject\CommandResult;
use KaririCode\Console\ValueObject\TraceId;

/**
 * PSR-14 event: A command returned a result, successful or not; `$result->isSuccess()`
 * tells which, and `$result->durationMs` how long `execute()` took.
 *
 * Dispatched by EventMiddleware; listeners correlate it with the run's log
 * records and span through `$traceId`.
 *
 *   $dispatcher->dispatch(new CommandFinished(result: CommandResult::success('deploy'), traceId: TraceId::generate()));
 *
 * Preconditions: dispatched for any returned result, successful or not.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Event\CommandFinished;
 * use KaririCode\Console\ValueObject\CommandResult;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * $result = CommandResult::success('orders:sync', durationMs: 12.5);
 * $finished = new CommandFinished($result, TraceId::generate());
 *
 * assert($finished->result->isSuccess() && $finished->result->durationMs === 12.5);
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
final readonly class CommandFinished
{
    public function __construct(
        public CommandResult $result,
        public TraceId $traceId,
    ) {}
}
