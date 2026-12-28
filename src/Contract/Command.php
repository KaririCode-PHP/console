<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\Enum\ExitCode;

/**
 * A terminal command: identity, input schema, and executable behaviour.
 *
 * Commands are plain objects — no base class. Identity is exposed as
 * interface properties (PHP 8.4) rather than getName()/getDescription()
 * accessors (Specification 4.8.1 §18: no getters without hooks). Implementations
 * typically satisfy them with virtual get hooks:
 *
 *   public string $name { get => 'greet'; }
 *
 * Preconditions: configure() declares every argument and option that execute()
 * reads.
 *
 * Thread-safety: the implementation decides; the Application calls it from one
 * flow at a time.
 *
 * Side effects: the implementation's own; the contract requires none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\Application;
 * use KaririCode\Console\Core\CommandRegistry;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\BufferedOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $greet = new class implements Command {
 *     public string $name = 'greet';
 *     public string $description = 'Greets a customer';
 *
 *     public function configure(InputDefinition $definition): void
 *     {
 *         $definition->addArgument(new ArgumentDescriptor('name', 'Customer name'));
 *     }
 *
 *     public function execute(Input $input, Output $output): ExitCode
 *     {
 *         $output->writeln('Hello, ' . $input->getArgument('name'));
 *
 *         return ExitCode::Success;
 *     }
 * };
 *
 * $output = new BufferedOutput();
 * $application = new Application(new CommandRegistry())->add($greet);
 * $result = $application->run('greet', new ArrayInput(['name' => 'Ana']), $output);
 *
 * assert($result->isSuccess() && $output->fetch() === "Hello, Ana\n");
 * ```
 *
 * References: SPEC-001 §4.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface Command
{
    // ── Identity ─────────────────────────────────────────────────────────

    /** Invocation name used on the command line (e.g. "cache:clear"). */
    public string $name { get; }

    /** One-line summary shown by `list` and `help`. */
    public string $description { get; }

    // ── Lifecycle ────────────────────────────────────────────────────────

    /** Declares accepted arguments and options on the (mutable) definition. */
    public function configure(InputDefinition $definition): void;

    /** Performs the command's work against already-parsed input. */
    public function execute(Input $input, Output $output): ExitCode;
}
