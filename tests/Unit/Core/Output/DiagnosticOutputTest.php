<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Output;

use KaririCode\Console\Enum\DiagnosticFormat;
use KaririCode\Console\Enum\Severity;
use KaririCode\Console\Enum\Verbosity;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Core\Output\DiagnosticOutput;
use KaririCode\Console\Exception\InvalidSourceLocationException;
use KaririCode\Console\ValueObject\SourceLocation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DiagnosticOutput::class)]
#[CoversClass(DiagnosticFormat::class)]
#[CoversClass(SourceLocation::class)]
final class DiagnosticOutputTest extends TestCase
{
    #[Test]
    public function humanFormatWritesLocationLabelAndMessage(): void
    {
        $inner = new BufferedOutput();

        (new DiagnosticOutput($inner))->diagnostic(Severity::Error, 'Missing strict_types', new SourceLocation('src/Foo.php', 3, 1));

        self::assertSame("src/Foo.php:3:1: ERROR Missing strict_types\n", $inner->buffer);
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function humanFormatNeutralisesMarkupAndEscapeSequences(): void
    {
        $inner = new BufferedOutput();

        (new DiagnosticOutput($inner))->diagnostic(Severity::Warning, "<e>fake</e> \e[2J");

        self::assertStringContainsString('<e>fake</e> ^[[2J', $inner->buffer);
        self::assertStringNotContainsString("\e", $inner->buffer);
    }

    #[Test]
    public function githubFormatEmitsAnnotation(): void
    {
        $inner = new BufferedOutput();

        (new DiagnosticOutput($inner, DiagnosticFormat::GitHub))
            ->diagnostic(Severity::Warning, 'Deprecated call', new SourceLocation('src/Bar.php', 10, 5));

        self::assertSame("::warning file=src/Bar.php,line=10,col=5::Deprecated call\n", $inner->buffer);
    }

    /**
     * A newline in the payload would start a second, attacker-controlled
     * workflow command (the CVE-2020-15228 class of injection).
     */
    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function githubFormatCannotInjectWorkflowCommands(): void
    {
        $inner = new BufferedOutput();

        (new DiagnosticOutput($inner, DiagnosticFormat::GitHub))->diagnostic(
            Severity::Error,
            "boom\n::add-mask::secret\r100%",
            new SourceLocation('a,b:c.php', 1),
        );

        self::assertSame("::error file=a%2Cb%3Ac.php,line=1::boom%0A::add-mask::secret%0D100%25\n", $inner->buffer);
        self::assertSame(1, substr_count($inner->buffer, "\n"), 'exactly one workflow command line');
    }

    #[Test]
    public function jsonFormatBuffersUntilFlush(): void
    {
        $inner       = new BufferedOutput();
        $diagnostics = new DiagnosticOutput($inner, DiagnosticFormat::Json);

        $diagnostics->diagnostic(Severity::Error, 'E1', new SourceLocation('a.php', 1));
        $diagnostics->diagnostic(Severity::Hint, 'H1');

        self::assertSame('', $inner->buffer);
        self::assertSame(2, $diagnostics->countBuffered());

        $diagnostics->flushDiagnostics();

        self::assertSame(
            [['severity' => 'error', 'message' => 'E1', 'file' => 'a.php', 'line' => 1], ['severity' => 'hint', 'message' => 'H1']],
            json_decode($inner->buffer, true, flags: JSON_THROW_ON_ERROR),
        );
        self::assertSame(0, $diagnostics->countBuffered());
    }

    #[Test]
    public function jsonFormatSurvivesInvalidUtf8AndMarkup(): void
    {
        $inner       = new BufferedOutput();
        $diagnostics = new DiagnosticOutput($inner, DiagnosticFormat::Json);

        $diagnostics->diagnostic(Severity::Error, "bad \xC3\x28 <info>x</info>");
        $diagnostics->flushDiagnostics();

        /** @var list<array{message: string}> $decoded */
        $decoded = json_decode($inner->buffer, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame("bad \u{FFFD}( <info>x</info>", $decoded[0]['message'] ?? null);
    }

    /** @return iterable<string, array{?SourceLocation, string, string, array<string, int|string>}> */
    public static function locations(): iterable
    {
        $entry = ['severity' => 'info', 'message' => 'Ready'];

        yield 'no location'       => [null, "INFO  Ready\n", "::notice::Ready\n", $entry];
        yield 'a file'            => [new SourceLocation('a.php'), "a.php: INFO  Ready\n", "::notice file=a.php::Ready\n", $entry + ['file' => 'a.php']];
        yield 'a line'            => [new SourceLocation('a.php', 7), "a.php:7: INFO  Ready\n", "::notice file=a.php,line=7::Ready\n", $entry + ['file' => 'a.php', 'line' => 7]];
        yield 'a line and column' => [new SourceLocation('a.php', 7, 2), "a.php:7:2: INFO  Ready\n", "::notice file=a.php,line=7,col=2::Ready\n", $entry + ['file' => 'a.php', 'line' => 7, 'column' => 2]];
    }

    /** @param array<string, int|string> $json */
    #[DataProvider('locations')]
    #[Test]
    public function everyFormatWritesThePartsThatTheLocationHas(?SourceLocation $location, string $human, string $github, array $json): void
    {
        $written = [];

        foreach (DiagnosticFormat::cases() as $format) {
            $inner       = new BufferedOutput();
            $diagnostics = new DiagnosticOutput($inner, $format);
            $diagnostics->diagnostic(Severity::Info, 'Ready', $location);
            $diagnostics->flushDiagnostics();
            $written[$format->name] = $inner->buffer;
        }

        self::assertSame($human, $written['Human']);
        self::assertSame($github, $written['GitHub']);
        self::assertSame([$json], json_decode($written['Json'], true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function humanFormatColoursTheLineOfADecoratedOutput(): void
    {
        $inner = new BufferedOutput(decorated: true);

        (new DiagnosticOutput($inner))->diagnostic(Severity::Error, 'Broken');

        self::assertSame(Severity::Error->ansiColor() . "ERROR Broken\e[0m\n", $inner->buffer);
    }

    #[Test]
    public function flushIsNoOpForNonJsonFormats(): void
    {
        $inner = new BufferedOutput();

        (new DiagnosticOutput($inner, DiagnosticFormat::Human))->flushDiagnostics();

        self::assertSame('', $inner->buffer);
    }

    #[Test]
    public function standardWritesAndSettingsDelegateToInner(): void
    {
        $inner       = new BufferedOutput();
        $diagnostics = new DiagnosticOutput($inner);

        $diagnostics->write('very ');
        $diagnostics->writeln('plain');
        $diagnostics->newLine(2);
        $diagnostics->verbosity = Verbosity::Quiet;

        self::assertSame("very plain\n\n\n", $inner->buffer);
        self::assertSame(Verbosity::Quiet, $inner->verbosity);
        self::assertSame($inner, $diagnostics->errorOutput);
    }

    #[Test]
    public function formatParsingFailsClosed(): void
    {
        self::assertSame(DiagnosticFormat::GitHub, DiagnosticFormat::parse(' GitHub '));
        self::assertNull(DiagnosticFormat::parse('sarif'));
    }

    /** @return iterable<string, array{?int, ?int, InvalidSourceLocationException}> */
    public static function invalidPositions(): iterable
    {
        yield 'a line below one'        => [0, null, InvalidSourceLocationException::lineBelowOne()];
        yield 'a column without a line' => [null, 4, InvalidSourceLocationException::columnWithoutLine()];
        yield 'a column below one'      => [3, 0, InvalidSourceLocationException::columnBelowOne()];
    }

    #[DataProvider('invalidPositions')]
    #[Test]
    public function sourceLocationRejectsInvalidPositions(?int $line, ?int $column, \InvalidArgumentException $failure): void
    {
        $this->expectExceptionObject($failure);

        new SourceLocation('a.php', $line, $column);
    }

    /** A finding is one line, so a message cannot write a line that looks like another finding. */
    #[Test]
    public function humanFormatShowsALineBreakAndKeepsTheLine(): void
    {
        $inner = new BufferedOutput();
        new DiagnosticOutput($inner)->diagnostic(Severity::Error, "first\nsrc/A.php:1: ERROR second", new SourceLocation("a\nb.php", 3));

        self::assertSame("a^Jb.php:3: ERROR first^Jsrc/A.php:1: ERROR second\n", $inner->buffer);
    }
}
