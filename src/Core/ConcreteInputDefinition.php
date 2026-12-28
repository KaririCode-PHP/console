<?php

declare(strict_types=1);

namespace KaririCode\Console\Core;

use KaririCode\Console\Exception\UndefinedInputException;
use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
use KaririCode\Console\Contract\InputDefinition;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;

/**
 * Default InputDefinition built by Application for each dispatch.
 *
 * Invariants enforced at add-time (fail fast, before any input is parsed):
 *   - argument and option names are unique;
 *   - a required argument never follows an optional one;
 *   - nothing follows an array argument (it consumes the remaining tokens);
 *   - an option shortcut maps to exactly one option.
 *
 * Preconditions: names and shortcuts are unique; no argument follows an array
 * argument.
 *
 * Thread-safety: not safe to share while it is being filled.
 *
 * Side effects: the add methods change the definition.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('order', 'Order number'));
 * $definition->addOption(new OptionDescriptor('notify', 'Send e-mail', 'm', acceptsValue: false));
 *
 * $input = new ArgvInput(['A-1001', '-m']);
 * $input->parse($definition);
 *
 * assert($input->getOption('notify') === true);
 * ```
 *
 * References: SPEC-001 §5.3.
 *
 * @package KaririCode\Console\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class ConcreteInputDefinition implements InputDefinition
{
    /** @var list<ArgumentDescriptor> */
    public private(set) array $arguments = [];

    /** @var list<OptionDescriptor> */
    public array $options {
        get => array_values($this->optionsByName);
    }

    /** @var array<string, OptionDescriptor> */
    private array $optionsByName = [];

    // ── Arguments ────────────────────────────────────────────────────────

    #[\Override]
    public function addArgument(ArgumentDescriptor $argument): void
    {
        if ($this->hasArgument($argument->name)) {
            throw InvalidArgumentDefinitionException::alreadyDefined($argument->name);
        }

        if (array_any($this->arguments, static fn(ArgumentDescriptor $a): bool => $a->isArray)) {
            throw InvalidArgumentDefinitionException::afterArrayArgument($argument->name);
        }

        if ($argument->required && array_any($this->arguments, static fn(ArgumentDescriptor $a): bool => !$a->required)) {
            throw InvalidArgumentDefinitionException::requiredAfterOptional($argument->name);
        }

        $this->arguments[] = $argument;
    }

    #[\Override]
    public function hasArgument(string $name): bool
    {
        return array_any($this->arguments, static fn(ArgumentDescriptor $a): bool => $a->name === $name);
    }

    #[\Override]
    public function getArgument(string $name): ArgumentDescriptor
    {
        /** @var ArgumentDescriptor|null $argument Psalm types the result of array_find() as mixed (E-077). */
        $argument = array_find($this->arguments, static fn(ArgumentDescriptor $a): bool => $a->name === $name);

        return $argument ?? throw UndefinedInputException::argumentNotDefined($name);
    }

    // ── Options ──────────────────────────────────────────────────────────

    #[\Override]
    public function addOption(OptionDescriptor $option): void
    {
        if (isset($this->optionsByName[$option->name])) {
            throw InvalidOptionDefinitionException::alreadyDefined($option->name);
        }

        /** @var OptionDescriptor|null $clash Psalm types the result of array_find() as mixed (E-077). */

        $clash = $option->shortcut === null ? null : array_find(
            $this->optionsByName,
            static fn(OptionDescriptor $o): bool => $o->shortcut === $option->shortcut,
        );

        if ($clash !== null) {
            throw InvalidOptionDefinitionException::shortcutTaken(optionName: $option->name, shortcut: (string) $option->shortcut, takenBy: $clash->name);
        }

        $this->optionsByName[$option->name] = $option;
    }

    #[\Override]
    public function hasOption(string $name): bool
    {
        return isset($this->optionsByName[$name]);
    }

    #[\Override]
    public function getOption(string $name): OptionDescriptor
    {
        return $this->optionsByName[$name]
            ?? throw UndefinedInputException::optionNotDefined($name);
    }
}
