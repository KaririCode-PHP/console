<?php

declare(strict_types=1);

namespace KaririCode\Console\Attribute;

use Attribute;

/**
 * Declares a named option (--flag or --key=value) on a constructor parameter of an input DTO.
 *
 * When applied to a constructor parameter inside a #[MapInput] DTO, the
 * name defaults to the parameter name and InputMapper handles wiring
 * automatically (ADR-004).
 *
 * Preconditions: InputMapper reads it only from the constructor parameters of a
 * #[MapInput] DTO, never from a class. The default of the parameter counts; the
 * attribute's own $default counts only when the parameter has none; without
 * either, an option that is not given passes null, so the type must allow it. The
 * shortcut is one letter or digit; a flag (acceptsValue: false) takes no value
 * default.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Attribute\MapInput;
 * use KaririCode\Console\Attribute\Option;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Core\Input\InputMapper;
 *
 * #[MapInput]
 * final readonly class ReportInput
 * {
 *     public function __construct(
 *         #[Option(shortcut: 't', isArray: true)] public array $tag = [],
 *     ) {}
 * }
 *
 * $definition = new ConcreteInputDefinition();
 * InputMapper::registerInto(ReportInput::class, $definition);
 * $input = new ArgvInput(['-t', 'paid', '--tag=shipped']);
 * $input->parse($definition);
 *
 * assert(InputMapper::map(ReportInput::class, $input)->tag === ['paid', 'shipped']);
 * ```
 *
 * References: ADR-004; SPEC-001 §5.4.
 *
 * @package KaririCode\Console\Attribute
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Option
{
    public function __construct(
        /** Option name; defaults to parameter name when used on constructor params. */
        public ?string $name = null,
        public string $description = '',
        public ?string $shortcut = null,
        /** Used only when the parameter has no default of its own. */
        public mixed $default = null,
        public bool $acceptsValue = true,
        public bool $isArray = false,
    ) {}
}
