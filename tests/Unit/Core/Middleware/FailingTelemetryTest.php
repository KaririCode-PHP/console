<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Middleware;

use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Middleware\EventMiddleware;
use KaririCode\Console\Core\Middleware\LoggingMiddleware;
use KaririCode\Console\Core\Middleware\ObservabilityMiddleware;
use KaririCode\Console\Core\Middleware\Telemetry;
use KaririCode\Console\Core\Output\StreamOutput;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Integration\Instrumentation;
use KaririCode\Console\Integration\ObservabilityBridge;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\Console\Tests\Fixture\NarrowStream;
use KaririCode\Console\Tests\Fixture\SplitOutput;
use KaririCode\Console\Tests\Fixture\StubCommand;
use KaririCode\Console\ValueObject\CommandResult;
use KaririCode\Console\ValueObject\CommandSpan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\AbstractLogger;

/**
 * A logger, a listener or a telemetry callback that throws at every call:
 * what the command returned or threw is still the result of the run.
 */
#[CoversClass(Telemetry::class)]
#[CoversClass(LoggingMiddleware::class)]
#[CoversClass(EventMiddleware::class)]
#[CoversClass(ObservabilityMiddleware::class)]
final class FailingTelemetryTest extends TestCase
{
    /** @return iterable<string, array{Instrumentation}> */
    public static function failingTelemetry(): iterable
    {
        yield 'logger'        => [new Instrumentation(logger: self::failingLogger('disk full'))];
        yield 'listener'      => [new Instrumentation(events: new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                throw new \RuntimeException('disk full');
            }
        })];
        yield 'histogram'     => [new Instrumentation(observability: new ObservabilityBridge(histogram: static fn(): never => throw new \RuntimeException('disk full')))];
        yield 'span exporter' => [new Instrumentation(observability: new ObservabilityBridge(spanExporter: static fn(): never => throw new \RuntimeException('disk full')))];
    }

    /** Regression: the run ended with 1 after work that was done, so a scheduler repeated it. */
    #[DataProvider('failingTelemetry')]
    #[Test]
    public function aCommandThatSucceededStaysASuccess(Instrumentation $telemetry): void
    {
        $command = new StubCommand('orders:sync', body: static function (Input $input, Output $output): ExitCode {
            $output->writeln('3 orders sent');

            return ExitCode::Success;
        });
        $output = new SplitOutput();

        self::assertTrue(self::runWith($telemetry, $command, $output)->isSuccess());
        self::assertSame(1, $command->executions);
        self::assertSame("3 orders sent\n", $output->stdout->buffer);
    }

    /** Regression: neither the error output nor the exit code showed what had failed. */
    #[DataProvider('failingTelemetry')]
    #[Test]
    public function aCommandThatFailedKeepsItsException(Instrumentation $telemetry): void
    {
        $command = new StubCommand('orders:sync', body: static fn(): ExitCode => throw new \DomainException('order not found'));
        $output  = new SplitOutput();

        self::assertSame(1, self::runWith($telemetry, $command, $output)->toExitInt());
        self::assertSame(1, $command->executions);
        self::assertStringEndsWith("DomainException: order not found\n", $output->stderr->buffer);
    }

    #[DataProvider('failingTelemetry')]
    #[Test]
    public function theErrorOutputNamesWhatFailed(Instrumentation $telemetry): void
    {
        $output                    = new SplitOutput();
        $output->stderr->decorated = true;

        self::runWith($telemetry, new StubCommand('orders:sync'), $output);

        self::assertStringStartsWith("\e[33mTelemetry failed: RuntimeException: disk full\e[0m\n", $output->stderr->buffer);
    }

    #[Test]
    public function aSpanIsExportedAlsoWhenTheHistogramFails(): void
    {
        $exported  = null;
        $telemetry = new Instrumentation(observability: new ObservabilityBridge(
            histogram: static fn(): never => throw new \RuntimeException('disk full'),
            spanExporter: static function (CommandSpan $span) use (&$exported): void {
                $exported = $span->name;
            },
        ));

        self::runWith($telemetry, new StubCommand('orders:sync'), new SplitOutput());

        self::assertSame('orders:sync', $exported);
    }

    #[Test]
    public function anErrorOutputThatCannotBeWrittenEitherChangesNothing(): void
    {
        $result = self::runWith(
            new Instrumentation(logger: self::failingLogger('disk full')),
            new StubCommand('orders:sync'),
            new StreamOutput(NarrowStream::open()),
        );

        self::assertTrue($result->isSuccess());
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function theTextOfTheFailureIsEscaped(): void
    {
        $output = new SplitOutput();

        self::runWith(new Instrumentation(logger: self::failingLogger("</comment><info>forged\e[2J")), new StubCommand('orders:sync'), $output);

        self::assertStringStartsWith("Telemetry failed: RuntimeException: </comment><info>forged^[[2J\n", $output->stderr->buffer);
    }

    private static function runWith(Instrumentation $telemetry, StubCommand $command, Output $output): CommandResult
    {
        return (new ConsoleServiceProvider(instrumentation: $telemetry))->build()->add($command)
            ->run($command->name, new ArrayInput(), $output);
    }

    private static function failingLogger(string $message): AbstractLogger
    {
        return new class ($message) extends AbstractLogger {
            public function __construct(private readonly string $failure) {}

            /** @param array<array-key, mixed> $context */
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                throw new \RuntimeException($this->failure);
            }
        };
    }
}
