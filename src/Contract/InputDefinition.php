<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;

/**
 * Declares a command's accepted arguments and options.
 *
 * Mutated only through addArgument()/addOption() during configure(), which
 * enforce the ordering invariants; read through the collection properties
 * during parsing.
 *
 * Preconditions: names are unique; a required or array argument respects the
 * declaration order.
 *
 * Thread-safety: not safe to share while it is being filled.
 *
 * Side effects: the add methods change the definition.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $declare = static function (InputDefinition $definition): void {
 *     $definition->addArgument(new ArgumentDescriptor('order', 'Order number'));
 *     $definition->addOption(new OptionDescriptor('notify', 'Send e-mail', acceptsValue: false));
 * };
 * $definition = new ConcreteInputDefinition();
 * $declare($definition);
 *
 * assert($definition->hasArgument('order'));
 * assert($definition->getOption('notify')->isFlag());
 * ```
 *
 * References: SPEC-001 §5.3.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface InputDefinition
{
    /** @var list<ArgumentDescriptor> In positional order. */
    public array $arguments { get; }

    /** @var list<OptionDescriptor> In declaration order. */
    public array $options { get; }

    public function addArgument(ArgumentDescriptor $argument): void;

    public function hasArgument(string $name): bool;

    /** @throws \KaririCode\Console\Exception\UndefinedInputException when undeclared */
    public function getArgument(string $name): ArgumentDescriptor;

    public function addOption(OptionDescriptor $option): void;

    public function hasOption(string $name): bool;

    /** @throws \KaririCode\Console\Exception\UndefinedInputException when undeclared */
    public function getOption(string $name): OptionDescriptor;
}
