<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Prompt;

use KaririCode\Console\Core\Middleware\SignalFallback;
use KaririCode\Console\Enum\Signal;

/**
 * Reads one line, which Ctrl+C and SIGTERM end.
 *
 * PHP runs a signal handler between two instructions of the program, and
 * fgets() starts again when a signal interrupts it, so the handler ran only
 * after a line. stream_select() returns at a signal: the line is waited for
 * there. A handler of this class then calls what the prompt has to undo,
 * such as the hidden echo of a terminal, and passes the signal to the
 * disposition that was there before (SignalFallback).
 *
 * Preconditions: $stream is open and readable. One that has no descriptor, such as
 * php://memory, is read at once.
 *
 * Thread-safety: signal handlers belong to the whole process: one prompt at a
 * time.
 *
 * Side effects: waits for the stream and reads a line; replaces the handlers of
 * SIGINT and SIGTERM until the line is there.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Prompt\InterruptibleRead;
 *
 * $typed = fopen('php://memory', 'w+');
 * fwrite($typed, "Ana\n");
 * rewind($typed);
 * $read = new InterruptibleRead($typed);
 *
 * assert($read->line() === "Ana\n");
 * assert(!$read->interrupted);
 * ```
 *
 * References: ADR-007, ADR-008; SPEC-001 §9.
 * @see https://www.php.net/manual/en/function.stream-select.php
 *
 * @package KaririCode\Console\Core\Prompt
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   7.2.0
 *
 * @internal
 */
final class InterruptibleRead
{
    /** How long a signal that arrived just before the wait can stay unseen. */
    private const int WAIT_SECONDS = 1;

    /** Whether SIGINT or SIGTERM ended the wait, and the process goes on. */
    public private(set) bool $interrupted = false;

    /** @param resource $stream */
    public function __construct(private readonly mixed $stream) {}

    /** The line with its terminator; '' at the end of the input and after a signal. */
    public function line(): string
    {
        return $this->watched(fn(): string => $this->awaitLine() ? (string) fgets($this->stream) : '', undo: null);
    }

    /**
     * Runs $read while SIGINT and SIGTERM call $undo before whoever handles
     * them, or before they end the process.
     *
     * @param \Closure(): string      $read
     * @param (\Closure(): void)|null $undo
     */
    public function watched(\Closure $read, ?\Closure $undo): string
    {
        $earlier = Signal::isSupported() ? $this->watch($undo) : [];

        try {
            return $read();
        } finally {
            foreach ($earlier as $signo => $disposition) {
                pcntl_signal($signo, $disposition);
            }
        }
    }

    /**
     * @param (\Closure(): void)|null $undo
     *
     * @return array<int, (callable(int, mixed=): void)|int> signal => the disposition to put back
     */
    private function watch(?\Closure $undo): array
    {
        $replaced = [];

        foreach ([SIGINT, SIGTERM] as $signo) {
            /** @var (callable(int, mixed=): void)|int $earlier The PHPStan and Psalm stubs of pcntl_signal_get_handler() disagree; this is its documented return type (E-077). */
            $earlier = pcntl_signal_get_handler($signo); // @phpstan-ignore varTag.nativeType (stubs disagree; Psalm needs the handler signature pcntl_signal() declares)

            if ($earlier === SIG_IGN || ($earlier === SIG_DFL && $undo === null)) {
                continue; // the system does all there is to do
            }

            $replaced[$signo] = $earlier;
            pcntl_signal($signo, handler: $this->handler($earlier, $undo), restart_syscalls: false);
        }

        return $replaced;
    }

    /**
     * @param (callable(int, mixed=): void)|int $earlier
     * @param (\Closure(): void)|null           $undo
     *
     * @return \Closure(int, mixed=): void
     */
    private function handler(callable|int $earlier, ?\Closure $undo): \Closure
    {
        return function (int $signo, mixed $info = null) use ($earlier, $undo): void {
            $this->interrupted = true;
            $undo === null || $undo();
            SignalFallback::deliver(signo: $signo, info: $info, earlier: $earlier);
        };
    }

    /** Waits for a line or the end of the input; false when a signal came first. */
    private function awaitLine(): bool
    {
        while (!$this->interrupted) {
            $readable = [$this->stream];
            $none     = null;

            try {
                $ready = @stream_select($readable, write: $none, except: $none, seconds: self::WAIT_SECONDS);
            } catch (\ValueError) {
                return true; // no descriptor to wait for
            }

            if ($ready === false && !self::wasSignalled()) {
                return true; // the system cannot wait for it
            }

            if (\is_int($ready) && $ready > 0) {
                return true;
            }

            \function_exists('pcntl_signal_dispatch') && pcntl_signal_dispatch();
        }

        return false;
    }

    /** PHP tells a signal apart from a failure only in the text of the warning: "Unable to select [4]: …". */
    private static function wasSignalled(): bool
    {
        return \defined('PCNTL_EINTR') && str_contains(error_get_last()['message'] ?? '', '[' . PCNTL_EINTR . ']');
    }
}
