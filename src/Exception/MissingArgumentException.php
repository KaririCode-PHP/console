<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * A required argument was not given, on the command line or in the input a
 * caller built.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9005
 * (ConsoleCode::MissingArgument). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidArgumentException, so a catch of that name takes it with the
 * other usage errors of its kind.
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
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Exception\MissingArgumentException;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('name', 'Customer name'));
 *
 * try {
 *     new ArrayInput()->parse($definition);
 * } catch (MissingArgumentException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->argumentName === 'name');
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
final class MissingArgumentException extends ValidationException implements InvalidArgumentException
{
    /** The argument, as its definition names it. */
    public private(set) string $argumentName = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::MissingArgument, message: $message);
    }

    public static function notGiven(string $argumentName): self
    {
        $failure = new self('The required argument ' . self::quote($argumentName) . ' was not given.');
        $failure->argumentName = $argumentName;

        return $failure;
    }
}
