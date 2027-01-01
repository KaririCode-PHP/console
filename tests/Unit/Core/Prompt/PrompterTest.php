<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Prompt;

use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Core\Prompt\Prompter;
use KaririCode\Console\Exception\InvalidAnswerException;
use KaririCode\Console\Exception\InvalidPromptException;
use KaririCode\Console\Exception\InvalidStreamException;
use KaririCode\Console\Tests\Fixture\SplitOutput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresFunction;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Prompter::class)]
final class PrompterTest extends TestCase
{
    #[Test]
    public function nonInteractivePromptsReturnDefaultsWithoutReading(): void
    {
        $prompter = self::prompter("SHOULD NOT BE READ\n", interactive: false);

        self::assertSame('d', $prompter->text('Name', default: 'd')->value);
        self::assertSame('s', $prompter->password('Secret', 's')->value);
        self::assertFalse($prompter->confirm('Sure?', default: false));
        self::assertSame('b', $prompter->select('Pick', ['a', 'b'], 1));
        self::assertSame([], $prompter->multiselect('Pick', ['a', 'b']));
    }

    #[Test]
    public function selectAcceptsAValidIndexAndDefaultsOnEmptyAnswer(): void
    {
        self::assertSame('c', self::prompter("2\n")->select('Pick', ['a', 'b', 'c']));
        self::assertSame('b', self::prompter("\n")->select('Pick', ['a', 'b', 'c'], 1));
    }

    /** Regression: "99" silently selected the last choice. */
    #[Test]
    public function selectReasksOnOutOfRangeAnswer(): void
    {
        $out = new SplitOutput();

        self::assertSame('a', self::prompter("99\nabc\n0\n", out: $out)->select('Pick', ['a', 'b']));
        self::assertSame(2, substr_count($out->stderr->buffer, 'is not one of 0..1'));
    }

    #[Test]
    public function selectGivesUpAfterThreeInvalidAnswers(): void
    {
        $this->expectException(InvalidAnswerException::class);
        $this->expectExceptionMessage('[CN_9012] No valid answer came in 3 attempts.');

        self::prompter("9\n9\n9\n0\n")->select('Pick', ['a', 'b']);
    }

    #[Test]
    public function selectRejectsEmptyChoicesAndBadDefault(): void
    {
        try {
            self::prompter('')->select('Pick', []);
            self::fail('empty choices accepted');
        } catch (InvalidPromptException $e) {
            self::assertSame(9025, $e->getCode());
        }

        try {
            self::prompter('')->select('Pick', ['a'], 5);
            self::fail('a default outside the choices accepted');
        } catch (InvalidPromptException $e) {
            self::assertSame([5, 1], [$e->defaultIndex, $e->choiceCount]);
        }
    }

    #[Test]
    public function selectReindexesAssociativeChoices(): void
    {
        self::assertSame('Beta', self::prompter("1\n")->select('Pick', ['x' => 'Alpha', 'y' => 'Beta']));
    }

    /** Regression: "a,b" was cast to 0 and silently selected the first choice. */
    #[Test]
    public function multiselectRejectsMalformedAnswersAndDeduplicates(): void
    {
        $out = new SplitOutput();

        self::assertSame(['b', 'c'], self::prompter("a,b\n2, 1,1\n", out: $out)->multiselect('Pick', ['a', 'b', 'c']));
        self::assertStringContainsString('must be indices', $out->stderr->buffer);
    }

    #[Test]
    public function multiselectEmptyAnswerKeepsDefaults(): void
    {
        self::assertSame(['a', 'c'], self::prompter("\n")->multiselect('Pick', ['a', 'b', 'c'], [2, 0]));
    }

    #[Test]
    public function confirmUnderstandsYesNoAndDefault(): void
    {
        self::assertTrue(self::prompter("yes\n")->confirm('Sure?', default: false));
        self::assertFalse(self::prompter("n\n")->confirm('Sure?'));
        self::assertTrue(self::prompter("\n")->confirm('Sure?'));
    }

    #[Test]
    public function textFallsBackToDefaultOnEmptyAnswer(): void
    {
        $answer = self::prompter("\n")->text('Name', default: 'Walmir');

        self::assertSame('Walmir', $answer->value);
    }

    /** A piped or in-memory stream never echoes, so no stty is involved. */
    #[Group('security')]
    #[Test]
    public function passwordReadsNonTerminalInputDirectly(): void
    {
        self::assertSame('s3cret', self::prompter("s3cret\n")->password('Secret')->value);
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function choicesAreEscapedBeforeDisplay(): void
    {
        $out = new SplitOutput();

        self::prompter("0\n", out: $out)->select('Pick', ['<e>fake</e>']);

        self::assertStringContainsString('[0] <e>fake</e>', $out->stdout->buffer);
    }

    #[Test]
    public function rejectsAnInputThatIsNotAStream(): void
    {
        $this->expectException(InvalidStreamException::class);

        new Prompter(new ArrayInput(), new BufferedOutput(), 'not a stream'); // @phpstan-ignore argument.type (deliberately invalid)
    }

    #[Test]
    public function spinRunsTheCallbackAndReturnsItsValueInBothModes(): void
    {
        $plain = new SplitOutput();
        $value = (new Prompter(new ArrayInput(), $plain, self::stream('')))->spin('Working', static fn(): int => 42);

        $color = new \KaririCode\Console\Core\Output\BufferedOutput(decorated: true);
        $again = (new Prompter(new ArrayInput(), $color, self::stream('')))->spin('Working', static fn(): string => 'ok');

        self::assertSame([42, 'ok'], [$value, $again]);
        self::assertSame("Working…\n", $plain->stdout->buffer);
        self::assertStringContainsString('✓', $color->buffer);
    }

    #[Test]
    public function textShowsEscapedSuggestions(): void
    {
        $out = new SplitOutput();

        self::prompter("\n", out: $out)->text('Branch', suggestions: ['main', '<e>dev</e>']);

        self::assertStringContainsString('Suggestions: main, <e>dev</e>', $out->stdout->buffer);
    }

    #[Test]
    public function multiselectRejectsAnOutOfRangeDefault(): void
    {
        $this->expectException(InvalidPromptException::class);
        $this->expectExceptionCode(9025);

        self::prompter('')->multiselect('Pick', ['a'], [3]);
    }

    /** @return resource */
    private static function stream(string $content)
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, $content);
        rewind($stream);

        return $stream;
    }

    /** ASVS 5.0 V6.2.8: a secret is used exactly as received (no trimming). */
    #[Test]
    public function passwordKeepsSurroundingSpaces(): void
    {
        self::assertSame('  s3cret  ', self::prompter("  s3cret  \r\n")->password('Secret')->value);
    }

    private static function prompter(string $answers, bool $interactive = true, ?SplitOutput $out = null): Prompter
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, $answers);
        rewind($stream);

        return new Prompter(new ArrayInput(interactive: $interactive), $out ?? new SplitOutput(), $stream);
    }

    /** @return iterable<string, array{\Closure(Prompter): mixed, mixed}> the prompt, and what a signal leaves */
    public static function promptsThatWait(): iterable
    {
        yield 'text takes its default' => [static fn(Prompter $prompter): string => $prompter->text('Name', default: 'app')->value, 'app'];
        yield 'a secret too' => [static fn(Prompter $prompter): string => $prompter->password('Token', 'none')->value, 'none'];
        yield 'a choice too' => [static fn(Prompter $prompter): string => $prompter->select('Pick', ['a', 'b'], 1), 'b'];
        yield 'a question is not confirmed' => [static fn(Prompter $prompter): bool => $prompter->confirm('Delete?', default: true), false];
    }

    /**
     * Nobody enters a line: the signal ends the prompt, and the handler that was there gets it at once.
     *
     * @param \Closure(Prompter): mixed $ask
     */
    #[Group('fail-closed')]
    #[Test]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresFunction('posix_kill')]
    #[DataProvider('promptsThatWait')]
    public function aSignalReachesItsHandlerAndEndsThePrompt(\Closure $ask, mixed $left): void
    {
        $pipes = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        self::assertIsArray($pipes);
        $seen    = [];
        $handler = static function (int $signo) use (&$seen): void {
            $seen[] = $signo;
        };
        pcntl_signal(SIGTERM, $handler);
        $sender = proc_open(['sh', '-c', 'sleep 0.3; kill -TERM ' . getmypid()], [], $unused);
        self::assertIsResource($sender);
        $started = microtime(true);

        try {
            $result = $ask(new Prompter(new ArrayInput(interactive: true), new BufferedOutput(), $pipes[0]));
            self::assertSame($handler, pcntl_signal_get_handler(SIGTERM), 'the handler is back');
        } finally {
            pcntl_signal(SIGTERM, SIG_DFL);
            proc_close($sender);
        }

        self::assertSame([[SIGTERM], $left], [$seen, $result]);
        self::assertLessThan(3.0, microtime(true) - $started);
    }

    /** A signal of another kind, such as the resize of a window, is no answer. */
    #[Test]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresFunction('posix_kill')]
    public function anotherSignalDoesNotEndThePrompt(): void
    {
        $pipes = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        self::assertIsArray($pipes);
        $seen = [];
        pcntl_signal(SIGUSR1, static function (int $signo) use (&$seen, $pipes): void {
            $seen[] = $signo;
            fwrite($pipes[1], "Ana\n");
        });
        $sender = proc_open(['sh', '-c', 'sleep 0.3; kill -USR1 ' . getmypid()], [], $unused);
        self::assertIsResource($sender);

        try {
            $name = new Prompter(new ArrayInput(interactive: true), new BufferedOutput(), $pipes[0])->text('Name')->value;
        } finally {
            pcntl_signal(SIGUSR1, SIG_DFL);
            proc_close($sender);
        }

        self::assertSame([[SIGUSR1], 'Ana'], [$seen, $name]);
    }
}
