<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * The value of an argument cannot be read as the type its parameter of a
 * #[MapInput] class declares: "abc" for an int, "1.5" for an int, "maybe"
 * for a bool.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9003
 * (ConsoleCode::InvalidArgumentValue). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\Console\Attribute\Argument;
 * use KaririCode\Console\Attribute\MapInput;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Core\Input\InputMapper;
 * use KaririCode\Console\Exception\InvalidArgumentValueException;
 *
 * #[MapInput]
 * final readonly class ScaleInput
 * {
 *     public function __construct(#[Argument] public int $replicas) {}
 * }
 *
 * $definition = new ConcreteInputDefinition();
 * InputMapper::registerInto(ScaleInput::class, $definition);
 * $input = new ArgvInput(['abc']);
 * $input->parse($definition);
 *
 * try {
 *     InputMapper::map(ScaleInput::class, $input);
 * } catch (InvalidArgumentValueException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->argumentName === 'replicas');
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
final class InvalidArgumentValueException extends ValidationException implements InvalidArgumentException
{
    /** The argument, as its definition names it. */
    public private(set) string $argumentName = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidArgumentValue, message: $message);
    }

    public static function notAnInteger(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' expects an integer.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function notANumber(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' expects a number.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function notYesOrNo(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' expects yes/no, true/false, on/off or 1/0.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function notASingleValue(string $argumentName): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' expects a single value.');
        $failure->argumentName = $argumentName;

        return $failure;
    }

    public static function notOneOf(string $argumentName, string $choices): self
    {
        $failure = new self('The argument ' . self::quote($argumentName) . ' expects one of: ' . $choices . '.');
        $failure->argumentName = $argumentName;

        return $failure;
    }
}
