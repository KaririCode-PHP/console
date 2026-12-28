<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\Enum\Signal;

/**
 * Opt-in contract for commands that react to POSIX signals.
 *
 * SignalMiddleware installs asynchronous PCNTL handlers for the subscribed
 * signals while execute() runs and restores the previous dispositions
 * afterwards (ADR-008).
 *
 * handleSignal() semantics:
 *   true  — handled; the command will wind down on its own (typically by
 *           setting a flag its work loop checks) and execution continues.
 *   false — not handled; the signal gets the treatment it would have had
 *           without the command: a previous PHP handler is called, SIG_IGN
 *           ignores it, and SIG_DFL terminates the process by that signal
 *           (GNU libc manual §24.4.2, "Handlers That Terminate the Process").
 *
 * Preconditions: the command runs under SignalMiddleware and the platform has
 * pcntl.
 *
 * Thread-safety: handlers run asynchronously on the same thread: only set state
 * there.
 *
 * Side effects: the implementation's own; returning true keeps the process
 * running.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Signalable;
 * use KaririCode\Console\Enum\Signal;
 *
 * $worker = new class implements Signalable {
 *     public array $subscribedSignals = [Signal::Interrupt, Signal::Terminate];
 *     public bool $stopping = false;
 *
 *     public function handleSignal(Signal $signal): bool
 *     {
 *         $this->stopping = true;   // finish the current job, then leave the loop
 *
 *         return true;
 *     }
 * };
 *
 * assert($worker->handleSignal(Signal::Terminate) && $worker->stopping);
 * ```
 *
 * References: ADR-008; SPEC-001 §8.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
interface Signalable
{
    /** @var list<Signal> Signals this command wants delivered to handleSignal(). */
    public array $subscribedSignals { get; }

    public function handleSignal(Signal $signal): bool;
}
