<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * Code asked a definition for an argument or an option it does not hold:
 * InputDefinition::getArgument() and getOption() throw where hasArgument()
 * and hasOption() answer false.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9023
 * (ConsoleCode::UndefinedInput). Its private constructor fixes the code;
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
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Exception\UndefinedInputException;
 *
 * try {
 *     new ConcreteInputDefinition()->getOption('dry-run');
 * } catch (UndefinedInputException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->name === 'dry-run');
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
final class UndefinedInputException extends ConfigurationException implements ConsoleException
{
    /** The name the code asked for. */
    public private(set) string $name = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::UndefinedInput, message: $message);
    }

    public static function argumentNotDefined(string $name): self
    {
        $failure = new self('The definition holds no argument of that name; ask hasArgument() first.');
        $failure->name = $name;

        return $failure;
    }

    public static function optionNotDefined(string $name): self
    {
        $failure = new self('The definition holds no option of that name; ask hasOption() first.');
        $failure->name = $name;

        return $failure;
    }
}
