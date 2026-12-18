<?php

declare(strict_types=1);

namespace KaririCode\Console\Core;

use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\UnexpectedOperandException;
use KaririCode\Console\Exception\UnknownArgumentException;
use KaririCode\Console\Exception\UnknownOptionException;

/**
 * The line Application writes on the error output for a failure: its
 * message, after the word of the command line the failure is about when
 * the command does not define that word (an unknown command, option or
 * argument, a surplus operand). A message never repeats such a word, since
 * messages also reach logs (errata E-047); the operator still reads it
 * here, as a JSON string, so a control character in it can neither move
 * the cursor nor start a line (ADR-019).
 *
 * Example:
 *
 *     FailureLine::of(UnknownOptionException::notDefined('lod'));
 *     // "--lod": [CN_9011] The command defines no option of that name.
 *
 * Preconditions: the caller escapes the line for its formatter
 * (AnsiFormatter::escape()).
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * References: KaririCode Specification 4.8.1 §8.4 and errata E-047; ADR-011,
 * ADR-019.
 *
 * @package KaririCode\Console\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   6.0.0
 *
 * @internal
 */
final class FailureLine
{
    public static function of(ConsoleException $failure): string
    {
        $word = match (true) {
            $failure instanceof CommandNotFoundException   => $failure->commandName,
            $failure instanceof UnknownOptionException     => $failure->option,
            $failure instanceof UnknownArgumentException   => $failure->argumentName,
            $failure instanceof UnexpectedOperandException => $failure->operand,
            default                                        => null,
        };

        return $word === null
            ? $failure->getMessage()
            : json_encode($word, flags: JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES) . ': ' . $failure->getMessage();
    }
}
