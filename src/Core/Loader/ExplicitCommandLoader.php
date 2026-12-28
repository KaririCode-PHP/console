<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Loader;

use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\CommandLoader;

/**
 * Loads commands from an explicit name → FQCN map.
 *
 * Use when attribute scanning is too expensive (e.g., large vendor
 * trees) or when deterministic ordering is required for tests.
 *
 *   $registry->addLoader(new ExplicitCommandLoader(['cache:warm' => WarmCommand::class]));
 *
 * Preconditions: the map goes from command name to class name; classes are
 * checked when run.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Command\ListCommand;
 * use KaririCode\Console\Core\Loader\ExplicitCommandLoader;
 *
 * $loader = new ExplicitCommandLoader(['orders:list' => ListCommand::class]);
 *
 * assert($loader->load() === ['orders:list' => ListCommand::class]);
 * assert($loader->isWarm());
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @package KaririCode\Console\Core\Loader
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class ExplicitCommandLoader implements CommandLoader
{
    /**
     * @param array<string, class-string<Command>> $map  name → FQCN
     */
    public function __construct(private readonly array $map) {}

    #[\Override]
    public function load(): array
    {
        return $this->map;
    }

    #[\Override]
    public function isWarm(): bool
    {
        return true;
    }
}
