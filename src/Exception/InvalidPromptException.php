<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A prompt was asked with no choices, or with a default index outside its
 * choices.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9025
 * (ConsoleCode::InvalidPrompt). Its private constructor fixes the code;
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
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Core\Prompt\Prompter;
 * use KaririCode\Console\Exception\InvalidPromptException;
 *
 * $prompter = new Prompter(new ArrayInput(), new NullOutput());
 *
 * try {
 *     $prompter->select('Region?', ['eu', 'us'], defaultIndex: 2);
 * } catch (InvalidPromptException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->defaultIndex === 2 && $refused->choiceCount === 2);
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
final class InvalidPromptException extends ConfigurationException implements ConsoleException
{
    /** The default index outside the choices. */
    public private(set) int $defaultIndex = 0;

    /** How many choices the prompt offered. */
    public private(set) int $choiceCount = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidPrompt, message: $message);
    }

    public static function noChoices(): self
    {
        return new self('A selection needs at least one choice.');
    }

    public static function defaultOutsideChoices(int $defaultIndex, int $choiceCount): self
    {
        $failure = new self('A default index lies outside the choices.');
        $failure->defaultIndex = $defaultIndex;
        $failure->choiceCount = $choiceCount;

        return $failure;
    }
}
