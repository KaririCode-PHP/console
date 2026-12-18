<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Signal;

use KaririCode\Console\Enum\Signal;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Signal::class)]
final class SignalEnumTest extends TestCase
{
    #[Test]
    public function labelReturnsHumanReadableName(): void
    {
        self::assertSame('SIGINT', Signal::Interrupt->label());
        self::assertSame('SIGTERM', Signal::Terminate->label());
        self::assertSame('SIGHUP', Signal::Hangup->label());
    }

    #[Test]
    public function pcntlConstantReturnsZeroWhenExtensionAbsent(): void
    {
        if (Signal::isSupported()) {
            $this->markTestSkipped('PCNTL is available — zero-fallback path not exercised');
        }

        self::assertSame(0, Signal::Interrupt->pcntlConstant());
    }

    #[Test]
    public function fromPcntlIntReturnsNullForUnknown(): void
    {
        if (!Signal::isSupported()) {
            $this->markTestSkipped('PCNTL unavailable');
        }

        self::assertNull(Signal::fromPcntlInt(99999));
    }

    #[Test]
    public function fromPcntlIntResolvesKnownSignals(): void
    {
        if (!Signal::isSupported()) {
            $this->markTestSkipped('PCNTL unavailable');
        }

        self::assertSame(Signal::Interrupt, Signal::fromPcntlInt(SIGINT));
        self::assertSame(Signal::Terminate, Signal::fromPcntlInt(SIGTERM));
        self::assertSame(Signal::Hangup, Signal::fromPcntlInt(SIGHUP));
    }
}
