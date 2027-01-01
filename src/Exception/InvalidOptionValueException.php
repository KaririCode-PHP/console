<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * An option takes no value and got one, needs a value and got none, or
 * holds a value that cannot be read as its type.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9004
 * (ConsoleCode::InvalidOptionValue). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
 * InvalidOptionException, so a catch of that name takes it with the other
 * usage errors of its kind.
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
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Exception\InvalidOptionValueException;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addOption(new OptionDescriptor('force', 'Skip checks', acceptsValue: false));
 *
 * try {
 *     new ArgvInput(['--force=yes'])->parse($definition);
 * } catch (InvalidOptionValueException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->optionName === 'force');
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
final class InvalidOptionValueException extends ValidationException implements InvalidOptionException
{
    /** The option, as its definition names it, without the leading dashes. */
    public private(set) string $optionName = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidOptionValue, message: $message);
    }

    public static function takesNoValue(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' takes no value.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function valueMissing(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects a value.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notAnInteger(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects an integer.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notANumber(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects a number.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notYesOrNo(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects yes/no, true/false, on/off or 1/0.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notASingleValue(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects a single value.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notOneOf(string $optionName, string $choices): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects one of: ' . $choices . '.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notAProgramName(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' expects a program name of letters, digits, "_", "." and "-".');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function notGiven(string $optionName): self
    {
        $failure = new self('The required option ' . self::quote('--' . $optionName) . ' was not given.');
        $failure->optionName = $optionName;

        return $failure;
    }
}
