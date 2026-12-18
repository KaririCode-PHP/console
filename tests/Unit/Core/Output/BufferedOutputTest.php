<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Output;

use KaririCode\Console\Enum\Verbosity;
use KaririCode\Console\Core\Output\BufferedOutput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(BufferedOutput::class)]
final class BufferedOutputTest extends TestCase
{
    #[Test]
    public function writelnAppendsNewline(): void
    {
        $output = new BufferedOutput();
        $output->writeln('hello');

        self::assertSame("hello\n", $output->buffer);
    }

    #[Test]
    public function fetchClearsBuffer(): void
    {
        $output = new BufferedOutput();
        $output->writeln('data');

        $content = $output->fetch();

        self::assertSame("data\n", $content);
        self::assertSame('', $output->buffer);
    }

    #[Test]
    public function verbosityGateSuppressesLowerPriorityMessages(): void
    {
        $output = new BufferedOutput(Verbosity::Normal);
        $output->writeln('verbose detail', Verbosity::Verbose);

        self::assertSame('', $output->buffer);
    }

    #[Test]
    public function verbosityGatePassesEqualLevel(): void
    {
        $output = new BufferedOutput(Verbosity::Verbose);
        $output->writeln('verbose detail', Verbosity::Verbose);

        self::assertStringContainsString('verbose detail', $output->buffer);
    }

    #[Test]
    public function newLineAddsCorrectNumberOfLineBreaks(): void
    {
        $output = new BufferedOutput();
        $output->newLine(3);

        self::assertSame("\n\n\n", $output->buffer);
    }

    #[Test]
    public function clearEmptiesBuffer(): void
    {
        $output = new BufferedOutput();
        $output->write('something');
        $output->clear();

        self::assertSame('', $output->buffer);
    }
}
