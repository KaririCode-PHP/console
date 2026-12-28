<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * A command loader cannot scan the place it was configured with: a
 * configuration problem the operator fixes.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9006
 * (ConsoleCode::CommandLoaderFailed). Its private constructor fixes the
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
 * use KaririCode\Console\Core\Loader\AttributeCommandLoader;
 * use KaririCode\Console\Exception\CommandLoaderException;
 *
 * try {
 *     new AttributeCommandLoader(['/srv/shop/Commandz'])->load();
 * } catch (CommandLoaderException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->path === '/srv/shop/Commandz');
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.6.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class CommandLoaderException extends ConfigurationException implements ConsoleException
{
    /** The path the loader was configured with. */
    public private(set) string $path = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::CommandLoaderFailed, message: $message);
    }

    public static function directoryMissing(string $path): self
    {
        $failure = new self('A directory the command loader scans does not exist.');
        $failure->path = $path;

        return $failure;
    }
}
