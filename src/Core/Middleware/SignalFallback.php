<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Middleware;

/**
 * Gives a signal that this package caught, and nobody handled, the treatment
 * that it would have had without the handler of this package (ADR-008).
 *
 * Preconditions: called from a signal handler, which PHP runs with every signal
 * blocked; ext-pcntl is there.
 *
 * Thread-safety: acts on the whole process.
 *
 * Side effects: calls the earlier handler, or ends the process by the signal.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Middleware\SignalFallback;
 *
 * $seen = [];
 * $earlier = static function (int $signo) use (&$seen): void {
 *     $seen[] = $signo;
 * };
 * SignalFallback::deliver(signo: 15, info: null, earlier: $earlier);
 *
 * assert($seen === [15]);
 * ```
 *
 * References: ADR-008; SPEC-001 §8.
 * @see https://www.gnu.org/software/libc/manual/html_node/Termination-in-Handler.html
 *
 * @package KaririCode\Console\Core\Middleware
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   7.2.0
 *
 * @internal
 */
final class SignalFallback
{
    /**
     * @param (callable(int, mixed=): void)|int $earlier the disposition before the handler: a handler, SIG_IGN or SIG_DFL
     */
    public static function deliver(int $signo, mixed $info, callable|int $earlier): void
    {
        if (is_callable($earlier)) {
            $earlier($signo, $info);

            return;
        }

        if ($earlier === SIG_IGN) {
            return;
        }

        pcntl_signal($signo, SIG_DFL);

        $pid = getmypid();

        // Never posix_kill(0, …): pid 0 signals the whole process group.
        if ($pid !== false && \function_exists('posix_kill')) {
            posix_kill($pid, $signo);

            return;
        }

        exit(128 + $signo); // shell convention for "terminated by signal N"
    }
}
