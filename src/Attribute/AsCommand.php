<?php

declare(strict_types=1);

namespace KaririCode\Console\Attribute;

use Attribute;

/**
 * Marks a class as a console command and carries its registration metadata.
 *
 * Used by AttributeCommandLoader (via KaririCode\ClassDiscovery) to
 * auto-register commands without manual wiring.
 *
 * Preconditions: the class carrying it implements Command; the name and aliases
 * follow the command grammar.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Attribute\AsCommand;
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\CommandRegistry;
 * use KaririCode\Console\Core\Loader\ExplicitCommandLoader;
 * use KaririCode\Console\Enum\ExitCode;
 *
 * #[AsCommand('user:create', description: 'Creates a user', aliases: ['adduser'])]
 * final class CreateUser implements Command
 * {
 *     public string $name = 'user:create';
 *     public string $description = 'Creates a user';
 *
 *     public function configure(InputDefinition $definition): void {}
 *
 *     public function execute(Input $input, Output $output): ExitCode
 *     {
 *         return ExitCode::Success;
 *     }
 * }
 *
 * $registry = new CommandRegistry();
 * $registry->addLoader(new ExplicitCommandLoader(['user:create' => CreateUser::class]));
 *
 * assert($registry->get('adduser')->className === CreateUser::class);
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @package KaririCode\Console\Attribute
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AsCommand
{
    /** @param list<string> $aliases */
    public function __construct(
        public string $name,
        public string $description = '',
        public array $aliases = [],
        public bool $hidden = false,
    ) {}
}
