<?php

declare(strict_types=1);

namespace KaririCode\Console\Integration;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * Groups the optional telemetry sinks for ConsoleServiceProvider (P5 signals:
 * logs, lifecycle events, metrics and spans). Logs and events use the PSR
 * standards the ecosystem shares (PSR-3, PSR-14, Specification 4.8.1 §31); metrics and
 * spans use ObservabilityBridge until the ecosystem settles a metrics port.
 *
 *   new Instrumentation(
 *       logger: $psrLogger,
 *       events: $psr14Dispatcher,
 *       observability: new ObservabilityBridge($meter->record(...), $tracer->export(...)),
 *   );
 *
 * Preconditions: every sink is optional; a null one adds no middleware.
 *
 * Thread-safety: immutable; as safe as the sinks it holds.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Integration\Instrumentation;
 * use KaririCode\Console\Provider\ConsoleServiceProvider;
 * use Psr\Log\NullLogger;
 *
 * $telemetry = new Instrumentation(logger: new NullLogger());
 * $application = new ConsoleServiceProvider(instrumentation: $telemetry)->build('Shop Admin');
 *
 * assert($telemetry->events === null && $application->name === 'Shop Admin');
 * ```
 *
 * References: ADR-010, ADR-013; SPEC-001 §14.
 *
 * @package KaririCode\Console\Integration
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.3.0
 *
 * @api
 */
final readonly class Instrumentation
{
    public function __construct(
        public ?LoggerInterface $logger = null,
        public ?EventDispatcherInterface $events = null,
        public ?ObservabilityBridge $observability = null,
    ) {}
}
