<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A command is registered under a malformed name or an alias another
 * command holds, or with a class that does not exist or is not a Command.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9022
 * (ConsoleCode::InvalidCommand). Its private constructor fixes the code;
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
 * use KaririCode\Console\Core\CommandRegistry;
 * use KaririCode\Console\Exception\InvalidCommandException;
 * use KaririCode\Console\ValueObject\CommandDescriptor;
 *
 * $registry = new CommandRegistry();
 * $registry->register(new CommandDescriptor('deploy', 'Deploys', 'App\\Deploy', aliases: ['d']));
 * $destroy = new CommandDescriptor('destroy', 'Destroys', 'App\\Destroy', aliases: ['d']);
 *
 * try {
 *     $registry->register($destroy);
 * } catch (InvalidCommandException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->alias === 'd' && $refused->owner === 'deploy');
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
final class InvalidCommandException extends ConfigurationException implements ConsoleException
{
    /** The command, or the malformed name or alias it was given. */
    public private(set) string $commandName = '';

    /** The alias another command holds; empty when the rule is not about one. */
    public private(set) string $alias = '';

    /** The command that holds the alias; empty otherwise. */
    public private(set) string $owner = '';

    /** The class registered for the command; empty when the rule is not about it. */
    public private(set) string $className = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidCommand, message: $message);
    }

    public static function malformedName(string $commandName): self
    {
        $failure = new self('A command name or alias starts with a letter or a digit and holds only letters, digits, ":", ".", "_" and "-".');
        $failure->commandName = $commandName;

        return $failure;
    }

    public static function aliasTaken(string $alias, string $commandName, string $owner): self
    {
        $failure = new self('The alias ' . self::quote($alias) . ' of the command ' . self::quote($commandName) . ' already belongs to ' . self::quote($owner) . '.');
        $failure->alias = $alias;
        $failure->commandName = $commandName;
        $failure->owner = $owner;

        return $failure;
    }

    public static function classMissing(string $commandName, string $className): self
    {
        $failure = new self('The class registered for the command ' . self::quote($commandName) . ' does not exist.');
        $failure->commandName = $commandName;
        $failure->className = $className;

        return $failure;
    }

    public static function notACommand(string $commandName, string $className): self
    {
        $failure = new self('The class registered for the command ' . self::quote($commandName) . ' does not implement Command.');
        $failure->commandName = $commandName;
        $failure->className = $className;

        return $failure;
    }
}
