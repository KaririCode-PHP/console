<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\Enum\Verbosity;

/**
 * Write-only sink for command output, with verbosity gating and markup.
 *
 * Messages may contain formatter markup (<info>, <e>, …). Untrusted text
 * must be passed through AnsiFormatter::escape() before being embedded in
 * markup (Specification 4.8.1 §20 — output is encoded for its sink).
 *
 * Preconditions: markup tags are interpreted; escape untrusted text with
 * AnsiFormatter::escape().
 *
 * Thread-safety: not safe to share between concurrent writers.
 *
 * Side effects: writes to the sink of the implementation.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\Output\BufferedOutput;
 * use KaririCode\Console\Enum\Verbosity;
 *
 * $report = static function (Output $output): void {
 *     $output->writeln('3 orders shipped');
 *     $output->writeln('A-1001, A-1002, A-1003', Verbosity::Verbose);
 * };
 * $output = new BufferedOutput();
 * $report($output);
 *
 * assert($output->fetch() === "3 orders shipped\n");
 * ```
 *
 * References: ADR-011; SPEC-001 §6.1.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface Output
{
    /** Messages whose verbosity exceeds this level are discarded. */
    public Verbosity $verbosity { get; set; }

    /** Whether markup is rendered as ANSI sequences (true) or stripped (false). */
    public bool $decorated { get; set; }

    /**
     * Sink for diagnostics. ConsoleOutput routes it to STDERR so errors never
     * pollute piped stdout; single-stream outputs return themselves.
     */
    public Output $errorOutput { get; }

    public function write(string $message, Verbosity $verbosity = Verbosity::Normal): void;

    public function writeln(string $message = '', Verbosity $verbosity = Verbosity::Normal): void;

    /** Writes $count line breaks (none when $count <= 0), gated like write(). */
    public function newLine(int $count = 1): void;
}
