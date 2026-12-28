<?php

declare(strict_types=1);

namespace KaririCode\Console\Integration;

use KaririCode\Console\ValueObject\CommandSpan;

/**
 * Hands Console's metrics and spans to the host's telemetry stack.
 *
 * Both sinks are optional closures, so Console carries no OpenTelemetry
 * dependency; a missing sink simply drops that signal (ADR-010).
 *
 *   new ObservabilityBridge(histogram: $meter->record(...), spanExporter: $tracer->export(...));
 *
 * Preconditions: a callback left null drops that signal.
 *
 * Thread-safety: keeps no state; as safe as the callbacks.
 *
 * Side effects: invokes the host's histogram and span closures.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Integration\ObservabilityBridge;
 *
 * $recorded = [];
 * $histogram = static function (string $name, float $value) use (&$recorded): void {
 *     $recorded[$name] = $value;
 * };
 * $bridge = new ObservabilityBridge(histogram: $histogram);
 * $bridge->recordHistogram('console.command.duration', 0.25, []);
 *
 * assert($recorded === ['console.command.duration' => 0.25]);
 * ```
 *
 * References: ADR-010; SPEC-001 §14.
 *
 * @package KaririCode\Console\Integration
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.3.0
 *
 * @api
 */
final readonly class ObservabilityBridge
{
    /**
     * @param \Closure(string, float, array<string, int|string>): void|null $histogram    ($name, $value, $attributes)
     * @param \Closure(CommandSpan): void|null                              $spanExporter
     */
    public function __construct(
        private ?\Closure $histogram = null,
        private ?\Closure $spanExporter = null,
    ) {}

    /** @param array<string, int|string> $attributes */
    public function recordHistogram(string $name, float $value, array $attributes): void
    {
        if ($this->histogram !== null) {
            ($this->histogram)($name, $value, $attributes);
        }
    }

    public function exportSpan(CommandSpan $span): void
    {
        if ($this->spanExporter !== null) {
            ($this->spanExporter)($span);
        }
    }
}
