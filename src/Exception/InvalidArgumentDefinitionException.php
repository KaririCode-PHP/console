<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A command defines an argument against the rules of the definition: a
 * malformed name, a required argument with a default, a duplicate, or an
 * order the parser cannot fill.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9020
 * (ConsoleCode::InvalidArgumentDefinition). Its private constructor fixes
 * the code; each named constructor states one rule.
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
 * use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('files', 'Files', required: false, isArray: true));
 *
 * try {
 *     $definition->addArgument(new ArgumentDescriptor('mode', 'Mode'));
 * } catch (InvalidArgumentDefinitionException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->argumentName === 'mode');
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
final class InvalidArgumentDefinitionException extends ConfigurationException implements ConsoleException
{
    /** The argument, as the definition was asked to name it. */
    public private(set) string $argumentName = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidArgumentDefinition, message: $message);
    }

    public static function malformedName(string $argumentName): self
    {
        $failure = new self('An argument name starts with a letter or a digit and holds only letters, digits, "_", ":", "." and "-".');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function requiredWithDefault(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' is required, so it takes no default.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function defaultNotAList(string $argumentName): self
    {
        $failure = new self('The array argument ' . self::quote($argumentName) . ' takes an array as its default.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function alreadyDefined(string $argumentName): self
    {
        $failure = new self('The command already defines the argument ' . self::quote($argumentName) . '.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function afterArrayArgument(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' follows an array argument, which takes every remaining operand.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function requiredAfterOptional(string $argumentName): self
    {
        $failure = new self('The required argument ' . self::quote($argumentName) . ' follows an optional one.');
        $failure->argumentName = $argumentName;

        return $failure;
    }
}
