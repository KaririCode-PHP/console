<?php

declare(strict_types=1);

namespace KaririCode\Console\Contract;

/**
 * Finds the command classes an application offers, by their names.
 *
 * Multiple loaders can be chained in CommandRegistry to support
 * attribute scanning, explicit registration, and cached warm-up.
 *
 * Preconditions: load() returns command names mapped to class names.
 *
 * Thread-safety: the implementation decides; a registry calls it from one flow.
 *
 * Side effects: the implementation's own, such as reading files.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\CommandLoader;
 * use KaririCode\Console\Core\Command\ListCommand;
 * use KaririCode\Console\Core\CommandRegistry;
 *
 * $loader = new class implements CommandLoader {
 *     public function load(): array
 *     {
 *         return ['orders:list' => ListCommand::class];
 *     }
 *
 *     public function isWarm(): bool
 *     {
 *         return true;
 *     }
 * };
 * $registry = new CommandRegistry();
 * $registry->addLoader($loader);
 *
 * assert($registry->get('orders:list')->className === ListCommand::class);
 * ```
 *
 * References: ADR-001.
 *
 * @package KaririCode\Console\Contract
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface CommandLoader
{
    /**
     * Returns a map of command name → FQCN.
     *
     * @return array<string, class-string<Command>>
     */
    public function load(): array;

    /**
     * Whether the loader can produce commands without external I/O.
     * Used by Application to decide whether to warm up a cache.
     */
    public function isWarm(): bool;
}
