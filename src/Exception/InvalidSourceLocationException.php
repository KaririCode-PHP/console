<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A source location of a diagnostic with a line or a column below 1, or a
 * column without a line.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9029
 * (ConsoleCode::InvalidSourceLocation). Its private constructor fixes the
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
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\InvalidSourceLocationException;
 * use KaririCode\Console\ValueObject\SourceLocation;
 *
 * try {
 *     new SourceLocation('orders.csv', line: 0);
 * } catch (InvalidSourceLocationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::InvalidSourceLocation);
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
final class InvalidSourceLocationException extends ConfigurationException implements ConsoleException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidSourceLocation, message: $message);
    }

    public static function lineBelowOne(): self
    {
        return new self('A line number starts at 1.');
    }

    public static function columnWithoutLine(): self
    {
        return new self('A column needs a line.');
    }

    public static function columnBelowOne(): self
    {
        return new self('A column number starts at 1.');
    }
}
