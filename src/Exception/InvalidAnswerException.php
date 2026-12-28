<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ValidationException;

/**
 * An answer to a prompt is not of the kind it asked for, or no valid
 * answer came before the prompt gave up.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Validation failure, code CN_9012
 * (ConsoleCode::InvalidAnswer). Its private constructor fixes the code;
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
 * use KaririCode\Console\Core\Prompt\PromptResult;
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\InvalidAnswerException;
 *
 * try {
 *     PromptResult::fromUserInput('two')->asInt();
 * } catch (InvalidAnswerException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::InvalidAnswer);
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
final class InvalidAnswerException extends ValidationException implements ConsoleException
{
    /** The attempts the prompt allowed, when it gave up; 0 otherwise. */
    public private(set) int $attempts = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidAnswer, message: $message);
    }

    public static function notYesOrNo(): self
    {
        return new self('The answer expects yes/no, y/n, true/false, on/off or 1/0.');
    }

    public static function notAnInteger(): self
    {
        return new self('The answer expects an integer.');
    }

    public static function noValidChoice(int $attempts): self
    {
        $failure = new self('No valid answer came in ' . $attempts . ' attempts.');
        $failure->attempts = $attempts;

        return $failure;
    }
}
