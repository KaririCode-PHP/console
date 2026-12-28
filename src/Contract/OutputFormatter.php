<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

/**
 * Renders console markup into the representation a sink expects.
 *
 * Preconditions: format() receives the message with its markup tags and the
 * two escapes of AnsiFormatter::escape(), which it has to undo: `\<` is a `<`,
 * and a backslash with a DEL after it is a backslash.
 *
 * Thread-safety: the implementation decides; "decorated" is mutable state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\OutputFormatter;
 * use KaririCode\Console\Core\Output\BufferedOutput;
 *
 * $upper = new class implements OutputFormatter {
 *     public bool $decorated = false;
 *
 *     public function format(string $message): string
 *     {
 *         return strtoupper($message);
 *     }
 * };
 * $output = new BufferedOutput(formatter: $upper);
 * $output->write('paid');
 *
 * assert($output->fetch() === 'PAID');
 * ```
 *
 * References: ADR-011; SPEC-001 §6.3.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface OutputFormatter
{
    /** Render markup as ANSI sequences (true) or strip it to plain text (false). */
    public bool $decorated { get; set; }

    public function format(string $message): string;
}
