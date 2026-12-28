<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A value that is not an open stream resource was given where Console
 * reads or writes a stream.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9026
 * (ConsoleCode::InvalidStream). Its private constructor fixes the code;
 * each named constructor states one rule.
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
 * use KaririCode\Console\Exception\InvalidStreamException;
 *
 * try {
 *     new StreamOutput('php://stdout');   // a string, not a stream
 * } catch (InvalidStreamException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::InvalidStream);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   6.0.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidStreamException extends ConfigurationException implements ConsoleException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidStream, message: $message);
    }

    public static function notAnOpenStream(): self
    {
        return new self('The value is not an open stream resource.');
    }
}
