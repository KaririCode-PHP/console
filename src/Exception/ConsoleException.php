<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ErrorCode;

/**
 * Every failure of KaririCode\Console: a final class on the base of its
 * kariricode/contract family, whose case of ConsoleCode is `$errorCode`.
 *
 * Since 6.0.0 it is an interface: each failure is its own final class
 * whose private constructor fixes the code, and each named constructor
 * states one rule (KaririCode Specification 4.8.1 §8.4, ADR-019). A catch
 * of this name keeps working; the static factories of 5.x are gone, and
 * the README maps each one to its named constructor.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\CommandRegistry;
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\ConsoleException;
 *
 * try {
 *     new CommandRegistry()->get('deploi');
 * } catch (ConsoleException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::CommandNotFound);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-003, ADR-014,
 * ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
interface ConsoleException extends \Throwable
{
    /** The case of ConsoleCode this failure carries; getCode() returns its value. */
    public ErrorCode $errorCode { get; }
}
