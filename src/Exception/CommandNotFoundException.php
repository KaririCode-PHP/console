<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\NotFoundException;

/**
 * No command or alias holds the name the command line gave. The terminal
 * shows that name before the message, which never repeats it (E-047,
 * ADR-019).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract NotFound failure, code CN_9001
 * (ConsoleCode::CommandNotFound). Its private constructor fixes the code;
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
 * use KaririCode\Console\Exception\CommandNotFoundException;
 *
 * try {
 *     new CommandRegistry()->get('deploi');
 * } catch (CommandNotFoundException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->commandName === 'deploi');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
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
final class CommandNotFoundException extends NotFoundException implements ConsoleException
{
    /** The name the command line gave, which no command or alias holds. */
    public private(set) string $commandName = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::CommandNotFound, message: $message);
    }

    public static function notRegistered(string $commandName): self
    {
        $failure = new self('No command is registered under that name; run "list" to see the commands.');
        $failure->commandName = $commandName;

        return $failure;
    }
}
