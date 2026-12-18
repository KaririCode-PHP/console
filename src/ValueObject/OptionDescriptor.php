<?php

declare(strict_types=1);

namespace KaririCode\Console\ValueObject;

use KaririCode\Console\Exception\InvalidOptionDefinitionException;

/**
 * Immutable descriptor for a command option (--flag or --key=value).
 *
 *   new OptionDescriptor('tag', 'Release tags', shortcut: 't', isArray: true);
 *
 * @package KaririCode\Console\ValueObject
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final readonly class OptionDescriptor
{
    public function __construct(
        public string $name,
        public string $description,
        public ?string $shortcut = null,
        public mixed $default = null,
        public bool $acceptsValue = true,
        public bool $isArray = false,
    ) {
        self::checkName(name: $name, shortcut: $shortcut);
        self::checkValue(name: $name, default: $default, acceptsValue: $acceptsValue, isArray: $isArray);
    }

    /** @throws InvalidOptionDefinitionException when the name or the shortcut is malformed */
    private static function checkName(string $name, ?string $shortcut): void
    {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9_:.-]*$/', $name) !== 1) {
            throw InvalidOptionDefinitionException::malformedName($name);
        }

        if ($shortcut !== null && preg_match('/^[A-Za-z0-9]$/', $shortcut) !== 1) {
            throw InvalidOptionDefinitionException::malformedShortcut($name, $shortcut);
        }
    }

    /** @throws InvalidOptionDefinitionException when the default does not fit a flag or an array option */
    private static function checkValue(string $name, mixed $default, bool $acceptsValue, bool $isArray): void
    {
        if (!$acceptsValue && ($isArray || ($default !== null && $default !== false))) {
            throw InvalidOptionDefinitionException::flagWithDefault($name);
        }

        if ($isArray && $default !== null && !is_array($default)) {
            throw InvalidOptionDefinitionException::defaultNotAList($name);
        }
    }

    public function isFlag(): bool
    {
        return !$this->acceptsValue;
    }
}
