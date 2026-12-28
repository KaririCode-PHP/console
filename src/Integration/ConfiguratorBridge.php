<?php

declare(strict_types=1);

namespace KaririCode\Console\Integration;

use KaririCode\Console\Core\Application;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Exception\InvalidSettingException;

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
 *   debug       bool          read by the host application, not by this package
 *   sysexits    bool          exit with the sysexits(3) code of each failure (default false, ADR-017)
 *
 * A setting that is absent or null reads as its default; one of another type
 * fails with CN_9031, which names it. A boolean is a bool or one of the
 * words "true"/"false", "1"/"0", "on"/"off", "yes"/"no", as filter_var()
 * reads them; the schema of ConsoleConfigProvider is stricter and takes only
 * a bool.
 *
 * Preconditions: the reader returns the array under the "console" key.
 *
 * Thread-safety: not safe for a concurrent first read; the array is then
 * cached.
 *
 * Side effects: calls the configuration reader on first access.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Enum\ExitCodePolicy;
 * use KaririCode\Console\Integration\ConfiguratorBridge;
 *
 * $settings = new ConfiguratorBridge(static fn (): array => ['name' => 'Shop', 'sysexits' => 'yes']);
 *
 * assert($settings->getApplicationName() === 'Shop');
 * assert($settings->getExitCodePolicy() === ExitCodePolicy::Sysexits);
 * assert($settings->getScanPaths() === []);
 * ```
 *
 * References: ADR-016; SPEC-001 §14.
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

    /** @throws InvalidSettingException when 'name' is not a string (CN_9031) */
    public function getApplicationName(): string
    {
        return $this->text('name', Application::DEFAULT_NAME);
    }

    /** @throws InvalidSettingException when 'version' is not a string (CN_9031) */
    public function getApplicationVersion(): string
    {
        return $this->text('version', Application::DEFAULT_VERSION);
    }

    /**
     * @return list<string>
     *
     * @throws InvalidSettingException when 'scan_paths' is not an array of strings (CN_9031)
     */
    public function getScanPaths(): array
    {
        $paths = $this->resolveConfig()['scan_paths'] ?? [];

        if (!is_array($paths) || !array_all($paths, static fn(mixed $path): bool => is_string($path))) {
            throw InvalidSettingException::notAListOfPaths('console.scan_paths');
        }

        /** @var array<array-key, string> $paths Psalm does not narrow by array_all() (E-077). */
        return array_values($paths);
    }

    /**
     * For the host application to read: nothing in this package calls it.
     *
     * @throws InvalidSettingException when 'debug' is not a boolean (CN_9031)
     */
    public function isDebug(): bool
    {
        return $this->flag('debug');
    }

    /**
     * Sysexits only when 'sysexits' is true: 1 and 2 stay the default for scripts.
     *
     * @throws InvalidSettingException when 'sysexits' is not a boolean (CN_9031)
     */
    public function getExitCodePolicy(): ExitCodePolicy
    {
        return $this->flag('sysexits') ? ExitCodePolicy::Sysexits : ExitCodePolicy::Conventional;
    }

    // ── Reading one setting ──────────────────────────────────────────────

    private function text(string $key, string $default): string
    {
        /** @var mixed $value Psalm reports a mixed assignment without it; a configuration value is untyped, narrowed below (E-077). */
        $value = $this->resolveConfig()[$key] ?? $default;

        return is_string($value) ? $value : throw InvalidSettingException::notAString('console.' . $key);
    }

    /** The boolean words are those of filter_var(). */
    private function flag(string $key): bool
    {
        return filter_var(value: $this->resolveConfig()[$key] ?? false, filter: FILTER_VALIDATE_BOOL, options: FILTER_NULL_ON_FAILURE)
            ?? throw InvalidSettingException::notABoolean('console.' . $key);
    }

    // ── Lazy resolution ──────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function resolveConfig(): array
    {
        return $this->config ??= ($this->configReader)();
    }
}
