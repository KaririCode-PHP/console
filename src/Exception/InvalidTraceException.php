<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A trace id, a span id or the times of a span break the rules of W3C
 * Trace Context.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9028
 * (ConsoleCode::InvalidTrace). Its private constructor fixes the code;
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
 * use KaririCode\Console\Exception\ConsoleCode;
 * use KaririCode\Console\Exception\InvalidTraceException;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * try {
 *     new TraceId('abc');
 * } catch (InvalidTraceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === ConsoleCode::InvalidTrace);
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
final class InvalidTraceException extends ConfigurationException implements ConsoleException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidTrace, message: $message);
    }

    public static function malformedTraceId(): self
    {
        return new self('A trace id is 32 lowercase hex characters, not all zeros.');
    }

    public static function malformedSpanId(): self
    {
        return new self('A span id is 16 lowercase hex characters, not all zeros.');
    }

    public static function spanEndsBeforeStart(): self
    {
        return new self('A span cannot end before it starts.');
    }
}
