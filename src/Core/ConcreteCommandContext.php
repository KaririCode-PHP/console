<?php

declare(strict_types=1);

namespace KaririCode\Console\Core;

use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\ValueObject\TraceId;

/**
 * Carries everything one command run needs through the middleware pipeline.
 *
 *   $context = new ConcreteCommandContext(
 *       commandName: 'deploy', input: $input, output: $output,
 *       command: $command, traceId: TraceId::generate(),
 *   );
 *
 * Preconditions: the input was parsed against the definition of the same
 * command.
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
 * assert($context->commandName === 'orders:sync');
 * assert(strlen($context->traceId->value) === 32);
 * ```
 *
 * References: ADR-005; SPEC-001 §7.
 *
 * @package KaririCode\Console\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
final readonly class ConcreteCommandContext implements CommandContext
{
    public function __construct(
        public string $commandName,
        public Input $input,
        public Output $output,
        public Command $command,
        public TraceId $traceId,
    ) {}
}
