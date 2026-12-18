<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\RuntimeException;

/**
 * A command ended on an exception it did not catch. Application reports it
 * with that exception as the previous one, which also decides the exit
 * status (ADR-017).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Runtime failure, code CN_9002
 * (ConsoleCode::CommandFailed). Its private constructor fixes the code;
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
 *     // execute() of the "deploy" command throws new \RuntimeException('boom'):
 *     $app->run('deploy', $input, $output);   // reports CommandExecutionException CN_9002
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
final class CommandExecutionException extends RuntimeException implements ConsoleException
{
    /** The name the command ran under. */
    public private(set) string $commandName = '';

    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: ConsoleCode::CommandFailed, message: $message, previous: $previous);
    }

    public static function threw(string $commandName, \Throwable $previous): self
    {
        $failure = new self('The command ' . self::quote($commandName) . ' ended on an exception it did not catch.', $previous);
        $failure->commandName = $commandName;

        return $failure;
    }
}
