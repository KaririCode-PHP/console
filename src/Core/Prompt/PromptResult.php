<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Prompt;

use KaririCode\Console\Exception\InvalidAnswerException;

/**
 * Immutable result of a user prompt.
 *
 * Carries the raw string value and whether the user explicitly provided
 * a response or the default was used. This distinction matters for
 * commands that behave differently when a user actively confirms vs.
 * silently accepts the default (ARFA 1.3 P1).
 *
 *   $retries = $prompter->text('Retries', default: '3')->asInt();
 *
 * Preconditions: asBoolean() and asInt() throw InvalidAnswerException on other
 * text.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Prompt\PromptResult;
 *
 * $answer = PromptResult::fromUserInput('3');
 *
 * assert($answer->asInt() === 3 && !$answer->isDefault);
 * assert(PromptResult::fromDefault('yes')->asBoolean());
 * ```
 *
 * References: ADR-007; SPEC-001 §9.
 *
 * @package KaririCode\Console\Core\Prompt
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
final readonly class PromptResult
{
    public function __construct(
        public string $value,
        public bool $isDefault = false,
    ) {}

    // ── Factories ────────────────────────────────────────────────────────

    public static function fromUserInput(string $value): self
    {
        return new self($value, isDefault: false);
    }

    public static function fromDefault(string $default): self
    {
        return new self($default, isDefault: true);
    }

    // ── Typed coercions ──────────────────────────────────────────────────

    /**
     * Same vocabulary as InputMapper: 1/true/yes/y/on and 0/false/no/n/off
     * (an empty answer is false). Anything else is rejected rather than
     * silently read as "no".
     *
     * @throws InvalidAnswerException on an unrecognised answer
     */
    public function asBoolean(): bool
    {
        return match (strtolower(trim($this->value))) {
            '1', 'true', 'yes', 'y', 'on'       => true,
            '0', 'false', 'no', 'n', 'off', ''  => false,
            default => throw InvalidAnswerException::notYesOrNo(),
        };
    }

    /**
     * An empty answer yields $default; anything else must be an integer
     * ("1.9" and "abc" are rejected, not truncated or replaced).
     *
     * @throws InvalidAnswerException when the answer is not an integer
     */
    public function asInt(int $default = 0): int
    {
        if (trim($this->value) === '') {
            return $default;
        }

        return filter_var(trim($this->value), filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE)
            ?? throw InvalidAnswerException::notAnInteger();
    }

    public function isEmpty(): bool
    {
        return $this->value === '';
    }
}
