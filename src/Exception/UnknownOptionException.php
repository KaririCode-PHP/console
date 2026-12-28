<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * The command line names an option, or a shortcut, that the command does
 * not define. The terminal shows it before the message, which never
 * repeats it (E-047, ADR-019).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9011
 * (ConsoleCode::UnknownOption). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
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
 * use KaririCode\Console\Exception\UnknownOptionException;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('name', 'Customer name'));
 *
 * try {
 *     new ArgvInput(['Ana', '--lod'])->parse($definition);
 * } catch (UnknownOptionException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->option === '--lod');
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
final class UnknownOptionException extends ValidationException implements InvalidOptionException
{
    /** The option as the command line writes it: `--name`, or `-n` for a shortcut. */
    public private(set) string $option = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::UnknownOption, message: $message);
    }

    public static function notDefined(string $optionName): self
    {
        $failure = new self('The command defines no option of that name.');
        $failure->option = '--' . $optionName;

        return $failure;
    }

    public static function notAShortcut(string $shortcut): self
    {
        $failure = new self('The command defines no option with that shortcut.');
        $failure->option = '-' . $shortcut;

        return $failure;
    }
}
