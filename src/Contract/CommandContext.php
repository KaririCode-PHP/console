<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\ValueObject\TraceId;

/**
 * Immutable dispatch context handed to every middleware layer.
 *
 * Carries the resolved command and its already-parsed I/O so middleware can
 * observe or short-circuit execution without re-resolving anything.
 *
 * Preconditions: the input is already parsed when a middleware receives the
 * context.
 *
 * Thread-safety: the references are read only; input and output are as safe as
 * their classes.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\CommandContext;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\ConcreteCommandContext;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * $command = new class implements Command {
 *     public string $name = 'orders:sync';
 *     public string $description = 'Sends new orders to the warehouse';
 *
 *     public function configure(InputDefinition $definition): void {}
 *
 *     public function execute(Input $input, Output $output): ExitCode
 *     {
 *         return ExitCode::Success;
 *     }
 * };
 * $context = new ConcreteCommandContext(
 *     'orders:sync', new ArrayInput(), new NullOutput(), $command, TraceId::generate(),
 * );
 *
 * $audit = static fn (CommandContext $c): string => $c->commandName . ' ' . $c->command->description;
 *
 * assert($audit($context) === 'orders:sync Sends new orders to the warehouse');
 * ```
 *
 * References: ADR-005; SPEC-001 §7.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
interface CommandContext
{
    /** Name the command was invoked by (may be an alias). */
    public string $commandName { get; }

    public Input $input { get; }

    public Output $output { get; }

    public Command $command { get; }

    /** Correlates the run's log records, events and span (E-021). */
    public TraceId $traceId { get; }
}
