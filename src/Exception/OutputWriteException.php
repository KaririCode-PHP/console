<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * An output stream could not be opened or written: a closed pipe, a full
 * disk.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Runtime failure, code CN_9007
 * (ConsoleCode::OutputWriteFailed). Its private constructor fixes the
 * code; each named constructor states one rule.
 *
 * Preconditions: built only by its named constructors. A message names
 * only what the definition or the registry holds; what the operator typed
 * that the command does not define, and every value, are typed data on
 * the failure (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Output\StreamOutput;
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\OutputWriteException;
 *
 * $output = new StreamOutput(fopen(__FILE__, 'r'));   // read only, like a broken pipe
 *
 * try {
 *     $output->writeln('done');
 * } catch (OutputWriteException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::OutputWriteFailed);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.6.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class OutputWriteException extends RuntimeException implements ConsoleException
{
    /** The URL of the stream that did not open; empty when a write failed. */
    public private(set) string $stream = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::OutputWriteFailed, message: $message);
    }

    public static function cannotOpen(string $stream): self
    {
        $failure = new self('The stream ' . self::quote($stream) . ' cannot be opened for writing.');
        $failure->stream = $stream;

        return $failure;
    }

    public static function writeFailed(): self
    {
        return new self('Writing to the output stream failed.');
    }
}
