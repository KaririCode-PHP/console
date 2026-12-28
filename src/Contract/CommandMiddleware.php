<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

use KaririCode\Console\ValueObject\CommandResult;

/**
 * Cross-cutting behaviour applied to every command in the pipeline.
 *
 * Middleware wraps Application::run() dispatch. Each middleware receives
 * a CommandContext and a $next callable pointing to the inner middleware
 * or the final command execution. Returning early (without calling $next)
 * short-circuits the pipeline.
 *
 * Built-in implementations:
 *   TimingMiddleware    — injects durationMs into CommandResult
 *   LoggingMiddleware   — emits structured PSR-3 log records
 *   SignalMiddleware    — installs PCNTL handlers before execute()
 *
 * This is a first-class feature that Symfony Console and Laravel Artisan
 * do not offer: they expose global event subscribers instead, which
 * cannot short-circuit execution.
 *
 * Preconditions: call $next($context) once to run the command, or not at all to
 * stop it.
 *
 * Thread-safety: the implementation decides; keep no per-command state when it
 * is shared.
 *
 * Side effects: the implementation's own.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\CommandContext;
 * use KaririCode\Console\Contract\CommandMiddleware;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\Application;
 * use KaririCode\Console\Core\CommandRegistry;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 * use KaririCode\Console\ValueObject\CommandResult;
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
 * $maintenance = new class implements CommandMiddleware {
 *     public function handle(CommandContext $context, callable $next): CommandResult
 *     {
 *         return CommandResult::failure($context->commandName, 'Closed for maintenance');
 *     }
 * };
 * $application = new Application(new CommandRegistry())->add($greet)->addMiddleware($maintenance);
 * $result = $application->run('greet', new ArrayInput(['name' => 'Ana']), new NullOutput());
 *
 * assert($result->errorMessage === 'Closed for maintenance');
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
interface CommandMiddleware
{
    /**
     * @param callable(CommandContext): CommandResult $next
     */
    public function handle(CommandContext $context, callable $next): CommandResult;
}
