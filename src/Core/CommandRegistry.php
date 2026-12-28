<?php

declare(strict_types=1);

namespace KaririCode\Console\Core;

use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Attribute\AsCommand;
use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\CommandLoader;
use KaririCode\Console\ValueObject\CommandDescriptor;

/**
 * Central registry for all registered commands.
 *
 * Loaders are evaluated lazily on first access (no I/O before the first lookup).
 * Descriptors are the only data stored here; command instances are
 * created on demand to keep memory usage proportional to invocation
 * count rather than registry size.
 *
 * Preconditions: an alias belongs to one command; loaders run on the first
 * read.
 *
 * Thread-safety: not safe to change while another flow reads it.
 *
 * Side effects: the first lookup runs the registered loaders, which may read files.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\CommandRegistry;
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
 * $registry = new CommandRegistry();
 * $registry->registerCommand($greet);
 *
 * assert($registry->has('greet') && !$registry->has('grete'));
 * assert($registry->get('greet')->description === 'Greets a customer');
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @package KaririCode\Console\Core
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class CommandRegistry
{
    /** @var list<CommandLoader> */
    private array $loaders = [];

    /** @var array<string, CommandDescriptor> — name → descriptor */
    private array $descriptors = [];

    private bool $loaded = false;

    // ── Registration ─────────────────────────────────────────────────────

    /**
     * Adds a source of command classes, which the next lookup reads. A class
     * it finds replaces the command of the same name, unless that one has the
     * same class and a factory, as every command given to registerCommand().
     */
    public function addLoader(CommandLoader $loader): void
    {
        $this->loaded = false;
        $this->loaders[] = $loader;
    }

    /**
     * Registers (or replaces, by primary name) a command.
     *
     * Replacing a command also drops the aliases of the one it replaces, so
     * an overridden `list` is not still reachable as `commands`. An alias may
     * not shadow a different command's name or alias.
     *
     * @throws InvalidCommandException when an alias belongs to another command
     */
    public function register(CommandDescriptor $descriptor): void
    {
        $replaced = $this->descriptors[$descriptor->name] ?? null;

        if ($replaced !== null && $replaced->name === $descriptor->name) {
            $this->descriptors = array_filter(
                $this->descriptors,
                static fn(CommandDescriptor $d): bool => $d !== $replaced,
            );
        }

        foreach ($descriptor->aliases as $alias) {
            $owner = $this->descriptors[$alias] ?? null;

            if ($owner !== null && $owner->name !== $descriptor->name) {
                throw InvalidCommandException::aliasTaken(alias: $alias, commandName: $descriptor->name, owner: $owner->name);
            }
        }

        $this->descriptors[$descriptor->name] = $descriptor;

        foreach ($descriptor->aliases as $alias) {
            $this->descriptors[$alias] = $descriptor;
        }
    }

    /**
     * Registers an already-built command, honouring its #[AsCommand]
     * aliases and hidden flag exactly as loader-discovered commands do.
     */
    public function registerCommand(Command $command): void
    {
        $metadata = $this->readAsCommandMetadata($command::class);

        $this->register(new CommandDescriptor(
            name: $command->name,
            description: $command->description,
            className: $command::class,
            aliases: $metadata->aliases ?? [],
            hidden: $metadata->hidden ?? false,
            factory: static fn(): Command => $command,
        ));
    }

    // ── Lookup ───────────────────────────────────────────────────────────

    public function has(string $name): bool
    {
        $this->ensureLoaded();

        return isset($this->descriptors[$name]);
    }

    public function get(string $name): CommandDescriptor
    {
        $this->ensureLoaded();

        return $this->descriptors[$name]
            ?? throw CommandNotFoundException::notRegistered($name);
    }

    /**
     * Returns all non-alias, non-hidden descriptors, sorted by name.
     *
     * @return list<CommandDescriptor>
     */
    public function all(bool $includeHidden = false): array
    {
        $this->ensureLoaded();

        $unique = [];
        foreach ($this->descriptors as $descriptor) {
            $unique[$descriptor->name] = $descriptor;
        }

        $visible = $includeHidden
            ? array_values($unique)
            : array_values(array_filter($unique, static fn(CommandDescriptor $d): bool => !$d->hidden));

        usort($visible, static fn(CommandDescriptor $a, CommandDescriptor $b): int => strcmp($a->name, $b->name));

        return $visible;
    }

    // ── Lazy load ────────────────────────────────────────────────────────

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        foreach ($this->loaders as $loader) {
            foreach ($loader->load() as $name => $className) {
                if ($this->isGiven($name, $className)) {
                    continue;
                }

                $metadata = $this->readAsCommandMetadata($className);

                $descriptor = new CommandDescriptor(
                    name: $name,
                    description: $metadata->description ?? '',
                    className: $className,
                    aliases: $metadata->aliases ?? [],
                    hidden: $metadata->hidden ?? false,
                );

                $this->register($descriptor);
            }
        }

        $this->loaded = true;
    }

    /** Whether a factory holds the command as it was given; from its class it would be built without arguments. */
    private function isGiven(string $name, string $className): bool
    {
        $known = $this->descriptors[$name] ?? null;

        return $known !== null && $known->factory !== null && $known->className === $className;
    }

    private function readAsCommandMetadata(string $className): ?AsCommand
    {
        if (!class_exists($className)) {
            return null;
        }

        $attributes = (new \ReflectionClass($className))
            ->getAttributes(AsCommand::class);

        if (empty($attributes)) {
            return null;
        }

        return $attributes[0]->newInstance();
    }
}
