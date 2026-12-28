<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * ConsoleNormalizer::normalize() was given an object that canNormalize()
 * refuses: the router asks canNormalize() first, so this marks a caller
 * that skipped that step (E-076).
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9008
 * (ConsoleCode::UnsupportedRequest). Its private constructor fixes the
 * code; each named constructor states one rule.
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
 * use KaririCode\Console\Exception\UnsupportedRequestException;
 * use KaririCode\Console\Integration\ConsoleNormalizer;
 *
 * try {
 *     new ConsoleNormalizer()->normalize(new stdClass());
 * } catch (UnsupportedRequestException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->type === 'stdClass');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.8.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class UnsupportedRequestException extends ConfigurationException implements ConsoleException
{
    /** The type of the object it was given, as get_debug_type() names it. */
    public private(set) string $type = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::UnsupportedRequest, message: $message);
    }

    public static function notACommandContext(string $type): self
    {
        $failure = new self('ConsoleNormalizer normalizes a CommandContext only; ask canNormalize() first.');
        $failure->type = $type;

        return $failure;
    }
}
