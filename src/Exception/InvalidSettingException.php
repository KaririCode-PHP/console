<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A 'console' setting that is present with a value of another type.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9031
 * (ConsoleCode::InvalidSetting). Its private constructor fixes the code;
 * each named constructor states the type the setting needs.
 *
 * Preconditions: built only by its named constructors. The setting is the
 * full path of the key, which is typed data and part of the message; the
 * rejected value is in neither (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Exception\InvalidSettingException;
 * use KaririCode\Console\Integration\ConfiguratorBridge;
 *
 * $settings = new ConfiguratorBridge(static fn (): array => ['debug' => 'maybe']);
 *
 * try {
 *     $settings->isDebug();
 * } catch (InvalidSettingException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->setting === 'console.debug');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-016, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   7.0.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidSettingException extends ConfigurationException implements ConsoleException
{
    /** The path of the setting, such as 'console.debug'. */
    public private(set) string $setting = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidSetting, message: $message);
    }

    public static function notAString(string $setting): self
    {
        $failure = new self("The setting {$setting} must be a string.");
        $failure->setting = $setting;

        return $failure;
    }

    public static function notABoolean(string $setting): self
    {
        $failure = new self("The setting {$setting} must be a boolean.");
        $failure->setting = $setting;

        return $failure;
    }

    public static function notAListOfPaths(string $setting): self
    {
        $failure = new self("The setting {$setting} must be an array of strings.");
        $failure->setting = $setting;

        return $failure;
    }
}
