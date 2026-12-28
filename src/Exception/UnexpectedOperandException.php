<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * The command line holds more operands than the command has arguments. The
 * terminal shows the first surplus operand before the message, which never
 * repeats it (E-047, ADR-019).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9009
 * (ConsoleCode::UnexpectedOperand). Its private constructor fixes the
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
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Exception\UnexpectedOperandException;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('name', 'Customer name'));
 *
 * try {
 *     new ArgvInput(['Ana', 'extra'])->parse($definition);
 * } catch (UnexpectedOperandException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->operand === 'extra' && $refused->accepted === 1);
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
final class UnexpectedOperandException extends ValidationException implements InvalidArgumentException
{
    /** The first operand beyond the arguments, as the command line holds it. */
    public private(set) string $operand = '';

    /** The arguments the command defines. */
    public private(set) int $accepted = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::UnexpectedOperand, message: $message);
    }

    public static function beyondTheArguments(string $operand, int $accepted): self
    {
        $failure = new self('The command line holds more operands than the ' . $accepted . ' argument(s) the command accepts.');
        $failure->operand = $operand;
        $failure->accepted = $accepted;

        return $failure;
    }
}
