<?php

declare(strict_types=1);

namespace KaririCode\Console\Attribute;

use Attribute;

/**
 * Declares a positional argument on a command class or DTO constructor parameter.
 *
 * When applied to a constructor parameter inside a #[MapInput] DTO, the
 * name defaults to the parameter name and InputMapper handles wiring
 * automatically (ADR-004).
 *
 *   public function __construct(
 *       #[Argument(description: 'Target environment')] public string $environment,
 *   ) {}
 *
 * Preconditions: InputMapper reads it from constructor parameters; it takes
 * "required" from the parameter.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Attribute\Argument;
 * use KaririCode\Console\Attribute\MapInput;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\InputMapper;
 *
 * #[MapInput]
 * final readonly class ShipInput
 * {
 *     public function __construct(
 *         #[Argument(description: 'Order number')] public string $order,
 *     ) {}
 * }
 *
 * $definition = new ConcreteInputDefinition();
 * InputMapper::registerInto(ShipInput::class, $definition);
 *
 * assert($definition->getArgument('order')->description === 'Order number');
 * assert($definition->getArgument('order')->required);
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
final readonly class Argument
{
    public function __construct(
        /** Argument name; defaults to parameter name when used on constructor params. */
        public ?string $name = null,
        public string $description = '',
        public bool $required = true,
        public mixed $default = null,
        public bool $isArray = false,
    ) {}
}
