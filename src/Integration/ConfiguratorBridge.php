<?php

declare(strict_types=1);

namespace KaririCode\Console\Integration;

use KaririCode\Console\Core\Application;
use KaririCode\Console\Enum\ExitCodePolicy;

/**
 * Typed, lazy view over the application's 'console' configuration.
 *
 * The reader closure runs once, on first access — not at construction —
 * so building the service graph never triggers configuration I/O. This
 * lazy resolution is why these are methods and not property hooks:
 * Specification 4.8.1 §11 forbids I/O and lazy initialisation inside hooks.
 *
 * Recognised keys:
 *   name        string        application name        (default Application::DEFAULT_NAME)
 *   version     string        application version     (default Application::DEFAULT_VERSION)
 *   scan_paths  list<string>  directories for #[AsCommand] discovery
 *   debug       bool          free-form flag for the host application
 *   sysexits    bool          exit with the sysexits(3) code of each failure (default false, ADR-017)
 *
 * Side effects: calls the configuration reader on first access.
 *
 * @package KaririCode\Console\Integration
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class ConfiguratorBridge
{
    /** @var array<string, mixed>|null */
    private ?array $config = null;

    /**
     * @param \Closure(): array<string, mixed> $configReader Returns the 'console' config array.
     */
    public function __construct(private readonly \Closure $configReader) {}

    // ── Typed accessors ──────────────────────────────────────────────────

    public function getApplicationName(): string
    {
        /** @var mixed $name Psalm reports a mixed assignment without it; a configuration value is untyped, narrowed below (E-077). */
        $name = $this->resolveConfig()['name'] ?? null;

        return is_string($name) ? $name : Application::DEFAULT_NAME;
    }

    public function getApplicationVersion(): string
    {
        /** @var mixed $version Psalm reports a mixed assignment without it; a configuration value is untyped, narrowed below (E-077). */
        $version = $this->resolveConfig()['version'] ?? null;

        return is_string($version) ? $version : Application::DEFAULT_VERSION;
    }

    /** @return list<string> */
    public function getScanPaths(): array
    {
        $paths = $this->resolveConfig()['scan_paths'] ?? [];

        if (!is_array($paths)) {
            return [];
        }

        /** @var list<string> $strings Psalm does not narrow array_filter() by is_string() (E-077). */
        $strings = array_values(array_filter($paths, is_string(...)));

        return $strings;
    }

    public function isDebug(): bool
    {
        return (bool) ($this->resolveConfig()['debug'] ?? false);
    }

    /** Sysexits only when 'sysexits' is true: 1 and 2 stay the default for scripts. */
    public function getExitCodePolicy(): ExitCodePolicy
    {
        return ($this->resolveConfig()['sysexits'] ?? false) === true ? ExitCodePolicy::Sysexits : ExitCodePolicy::Conventional;
    }

    // ── Lazy resolution ──────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function resolveConfig(): array
    {
        return $this->config ??= ($this->configReader)();
    }
}
