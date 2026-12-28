<?php

declare(strict_types=1);

namespace KaririCode\Console\Attribute;

use Attribute;

/**
 * Marks a final readonly class as an Input DTO target for InputMapper.
 *
 * Apply to the DTO class, then use #[Argument] and #[Option] on its
 * constructor parameters. InputMapper resolves the constructor via
 * reflection and injects parsed input values without mutating state.
 *
 * Values reach the DTO through its constructor in a single call, so the
 * DTO can be a final readonly class (a DPO, Specification 4.8.1 §5.1). Declare the
 * matching arguments/options by calling InputMapper::registerInto() from
 * the command's configure() — nothing is registered automatically.
 *
 * Preconditions: the class has a constructor, whose parameters are of the types
 * string, int, float, bool or array and not variadic; InputMapper::map() refuses
 * a class without this attribute.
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
 * use KaririCode\Console\Attribute\Option;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Core\Input\InputMapper;
 *
 * #[MapInput]
 * final readonly class DeployInput
 * {
 *     public function __construct(
 *         #[Argument('environment')] public string $environment,
 *         #[Option('force', acceptsValue: false)] public bool $force = false,
 *     ) {}
 * }
 *
 * $definition = new ConcreteInputDefinition();
 * InputMapper::registerInto(DeployInput::class, $definition);
 * $input = new ArgvInput(['production', '--force']);
 * $input->parse($definition);
 * $deploy = InputMapper::map(DeployInput::class, $input);
 *
 * assert($deploy->environment === 'production' && $deploy->force);
 * ```
 *
 * References: ADR-004; SPEC-001 §5.4.
 *
 * @package KaririCode\Console\Attribute
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class MapInput {}
