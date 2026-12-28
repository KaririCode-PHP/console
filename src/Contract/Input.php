<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

/**
 * Command input: raw tokens before parse(), typed values after it.
 *
 * Collections are exposed as read-only interface properties; single values
 * are looked up by name. Implementations must behave identically for the
 * same definition — ArrayInput exists so tests exercise exactly the rules
 * ArgvInput enforces in production (ARFA 1.3 P4).
 *
 * Preconditions: parse() is called before arguments and options are read.
 *
 * Thread-safety: not safe to share: parse() replaces the parsed values.
 *
 * Side effects: parse() changes the input object.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('order', 'Order number'));
 * $definition->addOption(new OptionDescriptor('carrier', 'Carrier', default: 'post'));
 *
 * $total = static function (Input $input) use ($definition): string {
 *     $input->parse($definition);
 *
 *     return $input->getArgument('order') . ' by ' . $input->getOption('carrier');
 * };
 *
 * assert($total(new ArgvInput(['A-1001'])) === 'A-1001 by post');
 * ```
 *
 * References: SPEC-001 §5.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface Input
{
    /** @var array<string, mixed> Parsed arguments, defaults applied. Empty before parse(). */
    public array $arguments { get; }

    /** @var array<string, mixed> Parsed options, defaults applied. Empty before parse(). */
    public array $options { get; }

    /** @var list<string> Raw argv-style tokens (empty for non-argv inputs). */
    public array $tokens { get; }

    /** False disables prompts: they return their defaults without reading input. */
    public bool $interactive { get; }

    /**
     * Validates the raw input against $definition and applies defaults.
     *
     * @throws \KaririCode\Console\Exception\InvalidArgumentException when the arguments break the definition
     * @throws \KaririCode\Console\Exception\InvalidOptionException when the options break the definition
     */
    public function parse(InputDefinition $definition): void;

    public function getArgument(string $name): mixed;

    public function hasArgument(string $name): bool;

    public function getOption(string $name, mixed $default = null): mixed;

    public function hasOption(string $name): bool;

}
