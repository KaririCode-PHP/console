<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Formatter;

use KaririCode\Console\Core\Formatter\AnsiFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(AnsiFormatter::class)]
final class AnsiFormatterTest extends TestCase
{
    #[Test]
    public function appliesKnownTagsWhenDecorated(): void
    {
        self::assertSame("\e[32mok\e[0m", (new AnsiFormatter(decorated: true))->format('<info>ok</info>'));
    }

    #[Test]
    public function stripsKnownTagsWhenNotDecorated(): void
    {
        self::assertSame('ok and error', (new AnsiFormatter(decorated: false))->format('<info>ok</info> and <e>error</e>'));
    }

    /** @return iterable<string, array{string}> */
    public static function textThatIsNotMarkup(): iterable
    {
        yield 'usage synopsis' => ['usage: greet <name> [<greeting>]'];
        yield 'comparison'     => ['a < b > c'];
        yield 'generic type'   => ['expects list<string>'];
        yield 'email'          => ['Walmir <walmir@example.org>'];
        yield 'unknown tag'    => ['<unknown>plain</unknown>'];
    }

    /** Regression: the 4.2 formatter deleted every <…> it did not know. */
    #[DataProvider('textThatIsNotMarkup')]
    #[Test]
    public function leavesNonMarkupUntouchedInBothModes(string $text): void
    {
        self::assertSame($text, (new AnsiFormatter(decorated: true))->format($text));
        self::assertSame($text, (new AnsiFormatter(decorated: false))->format($text));
    }

    #[Test]
    public function closingAnInnerStyleRestoresTheOuterOne(): void
    {
        self::assertSame(
            "\e[1mbold \e[32mgreen\e[0m\e[1m still bold\e[0m",
            (new AnsiFormatter(decorated: true))->format('<b>bold <info>green</info> still bold</b>'),
        );
    }

    #[Test]
    public function unclosedStyleIsResetAtEndOfMessage(): void
    {
        self::assertSame("\e[33mno close\e[0m", (new AnsiFormatter(decorated: true))->format('<comment>no close'));
    }

    #[Test]
    public function unbalancedClosingTagStaysVisible(): void
    {
        self::assertSame('oops</info>', (new AnsiFormatter(decorated: true))->format('oops</info>'));
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function escapedTextRendersLiterallyInsideMarkup(): void
    {
        $formatter = new AnsiFormatter(decorated: false);
        $hostile   = 'name</e><info>forged';

        self::assertSame('Error: name</e><info>forged', $formatter->format('<e>Error: ' . AnsiFormatter::escape($hostile) . '</e>'));
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function escapeNeutralisesTerminalControlSequences(): void
    {
        $escaped = AnsiFormatter::escape("clear\e[2J\rspoof\x07bell\u{009B}csi\ttab\nline");

        self::assertSame("clear^[[2J^Mspoof^Gbell\u{FFFD}csi\ttab\nline", $escaped);
        self::assertDoesNotMatchRegularExpression('/[\x00-\x08\x0B-\x1F\x7F]/', $escaped);
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function escapeScrubsInvalidUtf8(): void
    {
        self::assertTrue(mb_check_encoding(AnsiFormatter::escape("bad \xC3\x28 byte"), 'UTF-8'));
    }

    #[Test]
    public function escapePreservesAnExistingBackslashBeforeLessThan(): void
    {
        self::assertSame('C:\\<dir>', (new AnsiFormatter(decorated: false))->format(AnsiFormatter::escape('C:\\<dir>')));
    }

    /** @return iterable<string, array{string}> */
    public static function textsThatEndInABackslash(): iterable
    {
        yield 'directory'       => ['C:\\Users\\'];
        yield 'namespace'       => ['App\\'];
        yield 'two backslashes' => ['a\\\\'];
        yield 'nothing else'    => ['\\'];
        yield 'after a tag'     => ['</info>\\'];
    }

    /** Regression: the backslash escaped the tag after the text, which was printed and left the style open. */
    #[DataProvider('textsThatEndInABackslash')]
    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function escapedTextThatEndsInABackslashLeavesTheTagAfterItAlone(string $text): void
    {
        $message = '<info>' . AnsiFormatter::escape($text) . '</info> tail';

        self::assertSame("\e[32m{$text}\e[0m tail", (new AnsiFormatter(decorated: true))->format($message));
        self::assertSame("{$text} tail", (new AnsiFormatter(decorated: false))->format($message));
    }

    /** `xargs -0` reads names that a NUL separates, so a command must be able to write one. */
    #[Test]
    public function controlCharactersThatACommandWritesItselfAreKept(): void
    {
        $names = "a\\\0b.txt\0\x7F";

        self::assertSame($names, (new AnsiFormatter(decorated: false))->format($names));
    }

    #[Test]
    public function decoratedIsAPublicMutableSetting(): void
    {
        $formatter = new AnsiFormatter(decorated: true);
        $formatter->decorated = false;

        self::assertSame('x', $formatter->format('<info>x</info>'));
    }
}
