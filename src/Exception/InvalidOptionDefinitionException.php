<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A command defines an option against the rules of the definition: a
 * malformed name or shortcut, a flag with a value default, a duplicate, a
 * shortcut another option holds, or a global option claimed.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9021
 * (ConsoleCode::InvalidOptionDefinition). Its private constructor fixes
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
 * use KaririCode\Console\Exception\InvalidOptionDefinitionException;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addOption(new OptionDescriptor('force', 'Skip checks', 'f', acceptsValue: false));
 *
 * try {
 *     $definition->addOption(new OptionDescriptor('file', 'Input file', 'f'));
 * } catch (InvalidOptionDefinitionException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->optionName === 'file' && $refused->takenBy === 'force');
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
final class InvalidOptionDefinitionException extends ConfigurationException implements ConsoleException
{
    /** The option, as the definition was asked to name it, without the leading dashes. */
    public private(set) string $optionName = '';

    /** The shortcut the option asked for; empty when the rule is not about it. */
    public private(set) string $shortcut = '';

    /** The option that holds the shortcut already; empty otherwise. */
    public private(set) string $takenBy = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidOptionDefinition, message: $message);
    }

    public static function malformedName(string $optionName): self
    {
        $failure = new self('An option name starts with a letter or a digit and holds only letters, digits, "_", ":", "." and "-".');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function malformedShortcut(string $optionName, string $shortcut): self
    {
        $failure = new self('The shortcut of the option ' . self::quote('--' . $optionName) . ' is one letter or digit.');
        $failure->optionName = $optionName;
        $failure->shortcut = $shortcut;

        return $failure;
    }

    public static function flagWithDefault(string $optionName): self
    {
        $failure = new self('The flag ' . self::quote('--' . $optionName) . ' is never an array, and its default is null or false.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function defaultNotAList(string $optionName): self
    {
        $failure = new self('The array option ' . self::quote('--' . $optionName) . ' takes an array as its default.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function alreadyDefined(string $optionName): self
    {
        $failure = new self('The command already defines the option ' . self::quote('--' . $optionName) . '.');
        $failure->optionName = $optionName;

        return $failure;
    }

    public static function shortcutTaken(string $optionName, string $shortcut, string $takenBy): self
    {
        $failure = new self('The shortcut ' . self::quote('-' . $shortcut) . ' of the option ' . self::quote('--' . $optionName) . ' already belongs to ' . self::quote('--' . $takenBy) . '.');
        $failure->optionName = $optionName;
        $failure->shortcut = $shortcut;
        $failure->takenBy = $takenBy;

        return $failure;
    }

    public static function globalOptionClaimed(string $optionName): self
    {
        $failure = new self('The option ' . self::quote('--' . $optionName) . ' claims the name or the shortcut of a global option: --help, --quiet, --verbose, --version, --no-interaction, -h, -q, -v, -V or -n.');
        $failure->optionName = $optionName;

        return $failure;
    }
}
