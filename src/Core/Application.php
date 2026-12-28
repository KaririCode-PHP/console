<?php

declare(strict_types=1);

namespace KaririCode\Console\Core;

use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Exception\CommandExecutionException;
use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\CommandContext;
use KaririCode\Console\Contract\CommandMiddleware;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\InputDefinition;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Enum\Verbosity;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Core\Formatter\AnsiFormatter;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\ValueObject\CommandDescriptor;
use KaririCode\Console\ValueObject\CommandResult;
use KaririCode\Console\ValueObject\GlobalOptions;
use KaririCode\Console\ValueObject\OptionDescriptor;
use KaririCode\Console\ValueObject\TraceId;

/**
 * Turns the command line of a tool into the run of one command and an exit code
 * that a shell or cron can test.
 *
 * Dispatches an Input to the matching command through a MiddlewarePipeline,
 * then returns an immutable CommandResult. All I/O is delegated to the
 * provided Input and Output so the Application is testable without a real
 * terminal (ARFA 1.3 P4 — protocol agnosticism).
 *
 * Dispatch sequence (SPEC-001 §3):
 *   1. Resolve CommandDescriptor from CommandRegistry
 *   2. Instantiate command via descriptor factory or new $className()
 *   3. Build ConcreteInputDefinition via configure()
 *   4. Parse Input against the definition
 *   5. Build ConcreteCommandContext (immutable)
 *   6. Run context through MiddlewarePipeline → terminal executor
 *   7. Catch every Throwable; its exit code comes from the ExitCodePolicy
 *      (Conventional by default, Sysexits on request: ADR-017)
 *
 * Preconditions: no command option reuses a global name (help, quiet, verbose,
 * version, no-interaction).
 *
 * Thread-safety: one dispatch at a time per instance; register commands before
 * the first one.
 *
 * Side effects: run() and dispatch() execute commands and write to the output
 *               and its error output.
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
 * use KaririCode\Console\Core\Input\ArgvInput;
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
 * $application = new Application(new CommandRegistry(), 'Shop Admin', '2.1.0')->add($greet);
 * $output = new BufferedOutput();
 * $exit = $application->dispatch(new ArgvInput(['greet', 'Ana']), $output);
 *
 * assert($exit === 0 && $output->fetch() === "Hello, Ana\n");
 * ```
 *
 * References: ADR-005, ADR-017; SPEC-001 §3.
 *
 * @package KaririCode\Console\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class Application
{
    /** Long options owned by dispatch(); commands may not declare them. */
    private const array RESERVED_OPTIONS = ['help', 'quiet', 'verbose', 'version', 'no-interaction'];

    /** Name shown by help and list when the application sets none. */
    public const string DEFAULT_NAME = 'KaririCode Console';

    /** Version shown by --version when the application sets none. */
    public const string DEFAULT_VERSION = 'UNKNOWN';

    /** Shortcuts owned by dispatch(); commands may not declare them. */
    private const array RESERVED_SHORTCUTS = ['h', 'q', 'v', 'V', 'n'];

    private MiddlewarePipeline $pipeline;

    public function __construct(
        public readonly CommandRegistry $registry,
        public readonly string $name = self::DEFAULT_NAME,
        public readonly string $version = self::DEFAULT_VERSION,
        public readonly ExitCodePolicy $exitCodes = ExitCodePolicy::Conventional,
    ) {
        $this->pipeline = new MiddlewarePipeline();
    }

    // ── Configuration ────────────────────────────────────────────────────

    /** Appends a middleware; the first added is the outermost layer. */
    public function addMiddleware(CommandMiddleware $middleware): self
    {
        $this->pipeline = $this->pipeline->pipe($middleware);

        return $this;
    }

    /**
     * Registers a pre-built command (constructor injection, tests). Its
     * #[AsCommand] aliases and hidden flag are honoured, as for loaders.
     */
    public function add(Command $command): self
    {
        $this->registry->registerCommand($command);

        return $this;
    }

    // ── Entry points ─────────────────────────────────────────────────────

    /**
     * Resolves the command and global flags from raw tokens, then runs it.
     * Returns the process exit status for the bin/ script's exit().
     *
     * Grammar (global flags may appear anywhere before `--`):
     *
     *   app [global-flags] [command] [command-options/arguments]
     *
     *   -h, --help             help for the command (or the application)
     *   -V, --version          print "name version" and exit
     *   -q, --quiet            Verbosity::Quiet
     *   -v | -vv | -vvv        Verbose | VeryVerbose | Debug (also --verbose)
     *   -n, --no-interaction   prompts return their defaults
     *   --                     end of global flags (POSIX Guideline 10): later
     *                          tokens reach the command verbatim, and the
     *                          terminator itself is forwarded so the command's
     *                          parser treats them as operands too
     *
     * The first non-flag token names the command (default: "list").
     */
    public function dispatch(Input $input, Output $output): int
    {
        $options = GlobalOptions::parse($input->tokens, $input->interactive);

        if ($options->verbosity !== null) {
            $output->verbosity = $options->verbosity;
        }

        if ($options->wantsVersion) {
            return $this->printVersion($output)->exitCode();
        }

        if ($options->wantsHelp) {
            $helpInput = new ArgvInput($options->commandName === null ? [] : [$options->commandName], interactive: $options->interactive);

            return $this->run(commandName: 'help', input: $helpInput, output: $output)->toExitInt();
        }

        $commandInput = new ArgvInput($options->passthrough, interactive: $options->interactive);

        return $this->run(commandName: $options->commandName ?? 'list', input: $commandInput, output: $output)->toExitInt();
    }

    /**
     * Runs a command through the middleware pipeline and never throws:
     * every failure becomes a CommandResult and a message on the error
     * output (stderr under ConsoleOutput). When that output cannot be
     * written, the result still tells the failure.
     *
     * Exit semantics come from the ExitCodePolicy (ADR-017). Conventional:
     * invalid usage (unknown option, missing or surplus argument) →
     * ExitCode::Invalid (2, the GNU/bash usage-error status); anything else
     * that fails → ExitCode::Failure (1). Sysexits: the sysexits(3) code of
     * the failure's category, and 64 for a usage error.
     */
    public function run(string $commandName, Input $input, Output $output): CommandResult
    {
        $startNs = hrtime(as_number: true);

        try {
            $command = $this->instantiate($this->registry->get($commandName));
            $input->parse($this->defineInputFor($command));

            return $this->pipeline->run(
                new ConcreteCommandContext(
                    commandName: $commandName,
                    input: $input,
                    output: $output,
                    command: $command,
                    traceId: TraceId::generate(),
                ),
                $this->terminal($startNs),
            );
        } catch (\Throwable $e) {
            // Foreign throwables are reported as CN_9002 instead of a PHP
            // fatal; the original stays reachable via getPrevious() and
            // decides the exit code, so a NotFound of the application keeps
            // its meaning.
            $error = $e instanceof ConsoleException
                ? $e
                : CommandExecutionException::threw($commandName, $e);
            $this->reportError($error, $output);

            return new CommandResult(
                exitCode: $this->exitCodes->forFailure($e),
                commandName: $commandName,
                errorMessage: $error->getMessage(),
                durationMs: $this->elapsedMs($startNs),
            );
        }
    }

    /**
     * Instantiates a command and returns its populated definition, without
     * executing it. Used by help and completion; null when the command
     * cannot be built or is misconfigured, so callers degrade gracefully.
     */
    public function buildDefinitionFor(string $commandName): ?InputDefinition
    {
        try {
            return $this->defineInputFor($this->instantiate($this->registry->get($commandName)));
        } catch (\Throwable) {
            return null;
        }
    }

    // ── Internals ────────────────────────────────────────────────────────

    private function printVersion(Output $output): ExitCode
    {
        try {
            $output->writeln(AnsiFormatter::escape($this->name) . ' <info>' . AnsiFormatter::escape($this->version) . '</info>');
        } catch (OutputWriteException $e) {
            $this->reportError($e, $output);

            return $this->exitCodes->forFailure($e);
        }

        return ExitCode::Success;
    }

    /** @throws InvalidOptionDefinitionException when the command claims a global option */
    private function defineInputFor(Command $command): InputDefinition
    {
        $definition = new ConcreteInputDefinition();
        $command->configure($definition);

        /** @var OptionDescriptor|null $collision Psalm types the result of array_find() as mixed (E-077). */

        $collision = array_find(
            $definition->options,
            static fn(OptionDescriptor $option): bool => in_array($option->name, haystack: self::RESERVED_OPTIONS, strict: true)
                || ($option->shortcut !== null && in_array($option->shortcut, haystack: self::RESERVED_SHORTCUTS, strict: true)),
        );

        if ($collision !== null) {
            throw InvalidOptionDefinitionException::globalOptionClaimed($collision->name);
        }

        return $definition;
    }

    /**
     * The failure's line always, and the message of the exception a command
     * ended on; origin at -v; stack trace at -vvv. All text is escaped: the
     * line carries the word the operator typed, and the message of an
     * exception of the application may carry anything (ADR-011, ADR-019).
     */
    private function reportError(ConsoleException $error, Output $output): void
    {
        $origin = $error->getPrevious() ?? $error;

        try {
            $errors = $output->errorOutput;
            $errors->writeln('<e>' . AnsiFormatter::escape(FailureLine::of($error)) . '</e>');

            if ($origin !== $error) {
                $errors->writeln(AnsiFormatter::escape($origin::class . ': ' . $origin->getMessage()));
            }

            $errors->writeln(
                AnsiFormatter::escape(sprintf('%s at %s:%d', $origin::class, $origin->getFile(), $origin->getLine())),
                Verbosity::Verbose,
            );
            $errors->writeln(AnsiFormatter::escape($origin->getTraceAsString()), Verbosity::Debug);
        } catch (\Throwable) {
            // The error output cannot be written: the exit code is what still tells the failure
        }
    }

    /**
     * Innermost pipeline callable: executes the command. The policy reads
     * what the command returned, so middleware sees the final exit code.
     *
     * @param int $startNs hrtime(true) captured at run() entry
     * @return \Closure(CommandContext): CommandResult
     */
    private function terminal(int $startNs): \Closure
    {
        return fn(CommandContext $context): CommandResult => new CommandResult(
            exitCode: $this->exitCodes->forResult($context->command->execute($context->input, $context->output)),
            commandName: $context->commandName,
            durationMs: $this->elapsedMs($startNs),
        );
    }

    /**
     * Uses the descriptor's factory when present (built-ins needing the
     * Application, pre-built instances), else `new $className()`.
     */
    private function instantiate(CommandDescriptor $descriptor): Command
    {
        if ($descriptor->factory !== null) {
            return ($descriptor->factory)();
        }

        $className = $descriptor->className;

        // The command *is* registered; what is broken is its class, so report
        // it against the command's name as a Configuration failure (CN_9022).
        if (!class_exists($className)) {
            throw InvalidCommandException::classMissing($descriptor->name, $className);
        }

        if (!is_a($className, class: Command::class, allow_string: true)) {
            throw InvalidCommandException::notACommand($descriptor->name, $className);
        }

        return new $className();
    }

    private function elapsedMs(int $startNs): float
    {
        return (hrtime(as_number: true) - $startNs) / 1_000_000;
    }
}
