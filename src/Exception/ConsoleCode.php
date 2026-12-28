<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

/**
 * The codes of KaririCode\Console: block 9000–9099 of the registry,
 * prefix CN, so a message reads `[CN_9001] …` (ADR-003, ADR-019).
 *
 * Preconditions: a case keeps its value across minor releases; a new
 * failure takes a new value inside the block.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Exception\ConsoleCode;
 *
 * assert(ConsoleCode::CommandNotFound->value === 9001);
 * assert(ConsoleCode::prefix() === 'CN');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; kariricode/exception
 * SPEC-001; ADR-003, ADR-019.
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
enum ConsoleCode: int implements ErrorCode
{
    // The command line the operator typed: a usage error, or a command no name holds
    /** No command or alias holds the name the command line gave. */
    case CommandNotFound = 9001;
    /** The value of an argument cannot be read as the type its parameter declares. */
    case InvalidArgumentValue = 9003;
    /** An option takes no value and got one, needs one and got none, or holds one that cannot be read as its type. */
    case InvalidOptionValue = 9004;
    /** A required argument was not given. */
    case MissingArgument = 9005;
    /** The command line holds more operands than the command has arguments. */
    case UnexpectedOperand = 9009;
    /** The input names an argument the command does not define. */
    case UnknownArgument = 9010;
    /** The command line names an option, or a shortcut, the command does not define. */
    case UnknownOption = 9011;
    /** An answer to a prompt is not of the kind it asked for. */
    case InvalidAnswer = 9012;

    // A fault while a command runs: a later run may succeed
    /** A command ended on an exception it did not catch. */
    case CommandFailed = 9002;
    /** An output stream could not be opened or written. */
    case OutputWriteFailed = 9007;

    // The calling code or the configuration: only a change of them fixes it
    /** A command loader cannot scan the place it was configured with. */
    case CommandLoaderFailed = 9006;
    /** ConsoleNormalizer was given something that is not a CommandContext. */
    case UnsupportedRequest = 9008;
    /** A command defines an argument against the rules of the definition. */
    case InvalidArgumentDefinition = 9020;
    /** A command defines an option against the rules of the definition. */
    case InvalidOptionDefinition = 9021;
    /** A command is registered under a malformed name or a taken alias, or with a class that is not a Command. */
    case InvalidCommand = 9022;
    /** Code asked a definition for an argument or an option it does not hold. */
    case UndefinedInput = 9023;
    /** InputMapper was asked to fill a class it cannot fill. */
    case InvalidMapInputTarget = 9024;
    /** A prompt was asked with no choices or a default outside them. */
    case InvalidPrompt = 9025;
    /** A value that is not an open stream resource was given as a stream. */
    case InvalidStream = 9026;
    /** A secret prompt on a terminal that cannot hide what is typed. */
    case HiddenInputUnavailable = 9027;
    /** A trace id, a span id or the times of a span break the W3C Trace Context rules. */
    case InvalidTrace = 9028;
    /** A source location with a line or a column below 1, or a column without a line. */
    case InvalidSourceLocation = 9029;
    /** A progress bar with a negative total or a width below one column. */
    case InvalidProgressBar = 9030;
    /** A 'console' setting is present with a value of another type. */
    case InvalidSetting = 9031;

    #[\Override]
    public static function prefix(): string
    {
        return 'CN';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(9000, 9099);
    }
}
