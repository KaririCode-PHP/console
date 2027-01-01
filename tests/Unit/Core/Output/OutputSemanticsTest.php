<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Output;

use KaririCode\Console\Core\Formatter\ProgressBar;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Core\Output\ConsoleOutput;
use KaririCode\Console\Core\Output\NullOutput;
use KaririCode\Console\Core\Output\StreamOutput;
use KaririCode\Console\Enum\Verbosity;
use KaririCode\Console\Exception\ConsoleCode;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\InvalidStreamException;
use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Tests\Fixture\NarrowStream;
use KaririCode\Console\Tests\Fixture\SilentFilter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(BufferedOutput::class)]
#[CoversClass(StreamOutput::class)]
#[CoversClass(ConsoleOutput::class)]
#[CoversClass(NullOutput::class)]
#[CoversClass(ProgressBar::class)]
final class OutputSemanticsTest extends TestCase
{
    /** Regression: BufferedOutput stored raw markup that users never see. */
    #[Test]
    public function bufferedOutputHoldsWhatTheUserWouldSee(): void
    {
        $plain = new BufferedOutput();
        $plain->write('<info>ok</info>');

        $color = new BufferedOutput(decorated: true);
        $color->write('<info>ok</info>');

        self::assertSame('ok', $plain->buffer);
        self::assertSame("\e[32mok\e[0m", $color->buffer);
    }

    /** Regression: BufferedOutput::newLine() printed even in --quiet mode. */
    #[Test]
    public function newLineHonoursVerbosityAndZeroCount(): void
    {
        $quiet = new BufferedOutput(Verbosity::Quiet);
        $quiet->newLine(3);

        $normal = new BufferedOutput();
        $normal->newLine(0);
        $normal->newLine(-2);

        self::assertSame('', $quiet->buffer);
        self::assertSame('', $normal->buffer);
    }

    #[Test]
    public function streamOutputWritesFormattedTextToItsStream(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);

        $output = new StreamOutput($stream);
        $output->writeln('<comment>hi</comment>');
        $output->newLine(0);
        rewind($stream);

        self::assertFalse($output->decorated, 'a memory stream is not a TTY');
        self::assertSame("hi\n", stream_get_contents($stream));
        self::assertSame($output, $output->errorOutput);
    }

    #[Test]
    public function streamOutputLeavesOutWhatItsVerbosityHides(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);

        $output = new StreamOutput($stream, Verbosity::Quiet);
        $output->writeln('hidden');
        $output->verbosity = Verbosity::Normal;
        $output->newLine(2);
        rewind($stream);

        self::assertSame("\n\n", stream_get_contents($stream));
    }

    #[Test]
    public function bufferedOutputHoldsItsErrorOutputAndFollowsANewDecoration(): void
    {
        $output = new BufferedOutput();
        $output->errorOutput->write('<info>a</info>');
        $output->decorated = true;
        $output->errorOutput->write('<info>b</info>');

        self::assertSame("a\e[32mb\e[0m", $output->buffer);
    }

    #[Test]
    public function streamOutputRejectsNonStreams(): void
    {
        $this->expectException(InvalidStreamException::class);
        $this->expectExceptionCode(9026);

        new StreamOutput('php://stdout');
    }

    #[Test]
    public function consoleOutputKeepsStderrSeparateAndInSync(): void
    {
        $output = new ConsoleOutput(decorated: false);
        $output->verbosity = Verbosity::Debug;

        self::assertNotSame($output, $output->errorOutput);
        self::assertSame(Verbosity::Debug, $output->errorOutput->verbosity);
        self::assertFalse($output->errorOutput->decorated);
    }

    #[Test]
    public function nullOutputIgnoresSettings(): void
    {
        $output = new NullOutput();
        $output->verbosity = Verbosity::Debug;
        $output->decorated = true;

        self::assertSame(Verbosity::Quiet, $output->verbosity);
        self::assertFalse($output->decorated);
        self::assertSame($output, $output->errorOutput);
    }

    #[Test]
    public function nullOutputWritesNothing(): void
    {
        $output = new NullOutput();

        $this->expectOutputString('');

        $output->write('a');
        $output->writeln('b');
        $output->newLine(3);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function terminalEnvironments(): iterable
    {
        yield 'plain terminal'      => [['TERM' => 'xterm'], 'color'];
        yield 'NO_COLOR set'        => [['TERM' => 'xterm', 'NO_COLOR' => '1'], 'plain'];
        yield 'NO_COLOR empty'      => [['TERM' => 'xterm', 'NO_COLOR' => ''], 'color'];
        yield 'dumb terminal'       => [['TERM' => 'dumb'], 'plain'];
    }

    /**
     * Runs a child PHP whose stdout is a real pseudo-terminal, since colour
     * detection only matters on a TTY (https://no-color.org).
     *
     * @param array<string, string> $env
     */
    #[DataProvider('terminalEnvironments')]
    #[RequiresOperatingSystemFamily('Linux')]
    #[Test]
    public function colourDetectionOnARealTerminal(array $env, string $expected): void
    {
        $autoload = dirname(__DIR__, 4) . '/vendor/autoload.php';
        $code     = 'require ' . var_export($autoload, true) . ';'
            . 'echo (new KaririCode\Console\Core\Output\ConsoleOutput())->decorated ? "color" : "plain";';

        $process = @proc_open([PHP_BINARY, '-r', $code], [1 => ['pty'], 2 => ['pty']], $pipes, null, $env);

        if (!is_resource($process)) {
            self::markTestSkipped('This PHP build cannot allocate a pseudo-terminal.');
        }

        $seen = (string) @stream_get_contents($pipes[1]);
        proc_close($process);

        self::assertStringContainsString($expected, $seen);
    }

    // ── ProgressBar ──────────────────────────────────────────────────────

    /** Regression: a negative step made str_repeat() throw ValueError. */
    #[Test]
    public function progressBarClampsNegativeStepsAndPadsPercentOnTheLeft(): void
    {
        $output = new BufferedOutput(decorated: true);
        $bar    = new ProgressBar($output, total: 20, barWidth: 4);

        $bar->advance(-5);
        $bar->advance();

        self::assertSame(1, $bar->current);
        self::assertStringEndsWith('[░░░░]   5% 1/20', $output->buffer);
    }

    /** Regression: on a log every advance() packed a `\r` redraw into one line. */
    #[Test]
    public function progressBarWritesOneLinePerTenPercentOnUndecoratedOutput(): void
    {
        $log = new BufferedOutput();
        $bar = new ProgressBar($log, total: 50, barWidth: 10);

        $bar->start();
        for ($i = 0; $i < 50; $i++) {
            $bar->advance();
        }
        $bar->finish();

        self::assertStringNotContainsString("\r", $log->buffer);
        self::assertSame(11, substr_count($log->buffer, "\n"), '0%, 10%, …, 100%');
        self::assertStringEndsWith("[██████████] 100% 50/50\n", $log->buffer);
    }

    #[Test]
    public function progressBarFinishIsIdempotentAndSpinnerReportsOnce(): void
    {
        $tty = new BufferedOutput(decorated: true);
        $bar = new ProgressBar($tty, total: 2, barWidth: 2);
        $bar->finish();
        $bar->finish();
        $bar->advance();

        $log     = new BufferedOutput();
        $spinner = new ProgressBar($log);
        $spinner->advance(7);
        $spinner->finish();

        self::assertSame(1, substr_count($tty->buffer, "\n"));
        self::assertSame("✓ 7 items processed\n", $log->buffer);
    }

    #[Test]
    public function progressBarRejectsImpossibleDimensions(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProgressBar(new BufferedOutput(), total: 10, barWidth: 0);
    }

    // ── Output that cannot be written ────────────────────────────────────

    /** Regression: fwrite() failures were not surfaced consistently. */
    #[Group('fail-closed')]
    #[Test]
    public function streamOutputReportsFailedWrites(): void
    {
        $readOnly = fopen('php://memory', 'r');
        self::assertIsResource($readOnly);

        $this->expectException(ConsoleException::class);
        $this->expectExceptionCode(9007);

        (new StreamOutput($readOnly))->write('x');
    }

    /** Regression: the part that fitted on a disk that filled up counted as the whole report. */
    #[Group('fail-closed')]
    #[Test]
    public function streamOutputReportsAWriteThatIsCutShort(): void
    {
        $output = new StreamOutput(NarrowStream::open(6));

        try {
            $output->write('report of the day');
            self::fail('a part of the message was taken for the whole');
        } catch (OutputWriteException $e) {
            self::assertSame(9007, $e->getCode());
        }

        self::assertSame('report', NarrowStream::$written);
    }

    #[Test]
    public function streamOutputWritesTheRestOnceTheStreamTakesMore(): void
    {
        (new StreamOutput(NarrowStream::open(6, 0, 3, 0, 100)))->write('report of the day');

        self::assertSame('report of the day', NarrowStream::$written);
    }

    /** STDOUT in a terminal is non-blocking once STDIN is; a full one is no failure. */
    #[RequiresOperatingSystemFamily('Linux')]
    #[Test]
    public function streamOutputWaitsForASlowReaderOfANonBlockingStream(): void
    {
        $reader = proc_open([PHP_BINARY, '-n', '-r', 'usleep(100000); echo strlen(stream_get_contents(STDIN));'], [['pipe', 'r'], ['pipe', 'w'], ['null']], $pipes);
        self::assertIsResource($reader);
        self::assertTrue(stream_set_blocking($pipes[0], false));

        (new StreamOutput($pipes[0]))->write(str_repeat('0123456789', 100_000)); // a pipe holds 64 KiB
        fclose($pipes[0]);

        self::assertSame('1000000', stream_get_contents($pipes[1]));
        proc_close($reader);
    }

    /** php://temp does not say whether it blocks, and takes nothing once it cannot create its file. */
    #[Group('fail-closed')]
    #[Test]
    public function streamOutputFailsWhenATemporaryStreamCannotGrow(): void
    {
        $code  = 'require $argv[1]; $output = new \KaririCode\Console\Core\Output\StreamOutput(fopen("php://temp/maxmemory:10", "w+")); try { $output->write("more than ten bytes"); } catch (\Throwable $e) { echo $e->getMessage(); }';
        $child = proc_open([PHP_BINARY, '-n', '-d', 'sys_temp_dir=/nonexistent', '-r', $code, dirname(__DIR__, 4) . '/vendor/autoload.php'], [['null'], ['pipe', 'w'], ['null']], $pipes);
        self::assertIsResource($child);

        try {
            $ended = [$pipes[1]];
            $none  = null;
            self::assertSame(1, stream_select($ended, $none, $none, seconds: 5), 'write() waits for a stream that takes nothing');
            self::assertStringContainsString('CN_9007', (string) stream_get_contents($pipes[1]));
        } finally {
            proc_terminate($child, 9);
            proc_close($child);
        }
    }

    #[Test]
    public function streamOutputWritesNothingForAnEmptyMessage(): void
    {
        (new StreamOutput(NarrowStream::open()))->write('');

        self::assertSame('', NarrowStream::$written);
    }

    /** The stream has the text, so writing it again would never end. */
    #[Group('fail-closed')]
    #[Test]
    public function streamOutputFailsWhenAFilterOfANonBlockingStreamReportsNoBytes(): void
    {
        $pipes = stream_socket_pair(PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        self::assertIsArray($pipes);
        [$reader, $writer] = $pipes;
        stream_set_blocking($writer, false);
        stream_set_blocking($reader, false);
        stream_filter_register('test.silent', SilentFilter::class);
        self::assertIsResource(stream_filter_append($writer, 'test.silent', STREAM_FILTER_WRITE));

        try {
            new StreamOutput($writer)->write('report');
            self::fail('The write has no byte count to rely on.');
        } catch (OutputWriteException $refused) {
            self::assertSame(ConsoleCode::OutputWriteFailed, $refused->errorCode);
        }

        self::assertSame('report', fread($reader, 100), 'written once');
    }
}
