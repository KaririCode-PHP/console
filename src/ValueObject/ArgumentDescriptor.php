<?php

declare(strict_types=1);

namespace KaririCode\Console\ValueObject;

use KaririCode\Console\Exception\InvalidArgumentDefinitionException;

/**
 * Immutable descriptor for a command argument position.
 *
 * Arguments are positional tokens that are not prefixed with '--'.
 * Required arguments must appear before optional ones in the definition
 * (enforced by ConcreteInputDefinition at addArgument() time).
 *
 *   new ArgumentDescriptor('env', 'Target environment');
 *   new ArgumentDescriptor('regions', 'Regions', required: false, default: ['eu'], isArray: true);
 *
 * Preconditions: a required argument has no default; an array default is a
 * list.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $files = new ArgumentDescriptor('files', 'Files to import', required: false, isArray: true);
 *
 * assert($files->isOptional() && $files->isArray);
 * ```
 *
 * References: SPEC-001 §5.3.
 *
 * @package KaririCode\Console\ValueObject
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final readonly class ArgumentDescriptor
{
    public function __construct(
        public string $name,
        public string $description,
        public bool $required = true,
        public mixed $default = null,
        public bool $isArray = false,
    ) {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9_:.-]*$/', $name) !== 1) {
            throw InvalidArgumentDefinitionException::malformedName($name);
        }

        if ($required && $default !== null) {
            throw InvalidArgumentDefinitionException::requiredWithDefault($name);
        }

        if ($isArray && $default !== null && !is_array($default)) {
            throw InvalidArgumentDefinitionException::defaultNotAList($name);
        }
    }

    public function isOptional(): bool
    {
        return !$this->required;
    }
}
