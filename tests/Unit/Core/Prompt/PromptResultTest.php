<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Prompt;

use KaririCode\Console\Exception\InvalidAnswerException;
use KaririCode\Console\Attribute\MapInput;
use KaririCode\Console\Attribute\Option;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Input\InputMapper;
use KaririCode\Console\Core\Prompt\PromptResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PromptResult::class)]
final class PromptResultTest extends TestCase
{
    #[Test]
    public function fromUserInputMarksAsNotDefault(): void
    {
        $result = PromptResult::fromUserInput('hello');

        self::assertSame('hello', $result->value);
        self::assertFalse($result->isDefault);
    }

    #[Test]
    public function fromDefaultMarksAsDefault(): void
    {
        $result = PromptResult::fromDefault('fallback');

        self::assertSame('fallback', $result->value);
        self::assertTrue($result->isDefault);
    }

    #[Test]
    public function asBooleanRecognizesTrueValues(): void
    {
        foreach (['y', 'yes', 'Y', 'YES', '1', 'true', 'TRUE'] as $val) {
            self::assertTrue(
                PromptResult::fromUserInput($val)->asBoolean(),
                "Expected '{$val}' to be truthy",
            );
        }
    }

    #[Test]
    public function asBooleanRecognizesFalseValues(): void
    {
        foreach (['n', 'no', '0', 'false', ''] as $val) {
            self::assertFalse(
                PromptResult::fromUserInput($val)->asBoolean(),
                "Expected '{$val}' to be falsy",
            );
        }
    }

    #[Test]
    public function asIntConvertsNumericString(): void
    {
        self::assertSame(42, PromptResult::fromUserInput('42')->asInt());
    }

    /** Regression: "abc" silently became the default and "1.9" became 1. */
    #[Test]
    public function asIntIsStrictAndOnlyAnEmptyAnswerTakesTheDefault(): void
    {
        self::assertSame(99, PromptResult::fromUserInput('')->asInt(99));
        self::assertSame(42, PromptResult::fromUserInput(' 42 ')->asInt());

        foreach (['abc', '1.9', '4x'] as $answer) {
            try {
                PromptResult::fromUserInput($answer)->asInt(99);
                self::fail("accepted {$answer}");
            } catch (InvalidAnswerException $e) {
                self::assertSame(9012, $e->getCode());
                self::assertStringNotContainsString($answer, $e->getMessage(), 'the answer stays out of the message (E-047)');
            }
        }
    }

    /** @return iterable<string, array{string, ?bool}> */
    public static function booleanWords(): iterable
    {
        foreach (['1', 'true', 'yes', 'y', 'on', 'YES'] as $word) {
            yield "true:{$word}" => [$word, true];
        }
        foreach (['0', 'false', 'no', 'n', 'off'] as $word) {
            yield "false:{$word}" => [$word, false];
        }
        foreach (['treu', 'maybe', 'nope'] as $word) {
            yield "rejected:{$word}" => [$word, null];
        }
    }

    /**
     * Regression: the 4.2.2 changelog said PromptResult and InputMapper share
     * one boolean vocabulary; they did not ("on" was unknown here, typos were
     * silently false). Both are now checked against the same table.
     */
    #[DataProvider('booleanWords')]
    #[Test]
    public function booleanVocabularyMatchesInputMapper(string $word, ?bool $expected): void
    {
        self::assertSame($expected, self::attempt(static fn(): bool => PromptResult::fromUserInput($word)->asBoolean()));

        $input = new ArgvInput(["--flag={$word}"]);
        $definition = new ConcreteInputDefinition();
        InputMapper::registerInto(BooleanProbe::class, $definition);
        $input->parse($definition);

        self::assertSame($expected, self::attempt(static fn(): bool => InputMapper::map(BooleanProbe::class, $input)->flag));
    }

    /** @param \Closure(): bool $read */
    private static function attempt(\Closure $read): ?bool
    {
        try {
            return $read();
        } catch (ConsoleException) {
            return null;
        }
    }

    #[Test]
    public function isEmptyDetectsEmptyValue(): void
    {
        self::assertTrue(PromptResult::fromDefault('')->isEmpty());
        self::assertFalse(PromptResult::fromDefault('x')->isEmpty());
    }
}

#[MapInput]
final readonly class BooleanProbe
{
    public function __construct(
        #[Option]
        public bool $flag = false,
    ) {}
}
