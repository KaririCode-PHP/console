<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A progress bar with a negative total, or narrower than one column.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9030
 * (ConsoleCode::InvalidProgressBar). Its private constructor fixes the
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
 * use KaririCode\Console\Core\Formatter\ProgressBar;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\InvalidProgressBarException;
 *
 * try {
 *     new ProgressBar(new NullOutput(), total: -1);
 * } catch (InvalidProgressBarException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::InvalidProgressBar);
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
final class InvalidProgressBarException extends ConfigurationException implements ConsoleException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidProgressBar, message: $message);
    }

    public static function negativeTotal(): self
    {
        return new self('The total of a progress bar is 0, for an unknown total, or more.');
    }

    public static function widthBelowOne(): self
    {
        return new self('A progress bar is at least one column wide.');
    }
}
