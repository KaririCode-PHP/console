<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core;

use KaririCode\Console\Core\FailureLine;
use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\InvalidSourceLocationException;
use KaririCode\Console\Exception\UnexpectedOperandException;
use KaririCode\Console\Exception\UnknownArgumentException;
use KaririCode\Console\Exception\UnknownOptionException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What the operator reads for a failure: the word of the command line that
 * the message leaves out (E-047), as a JSON string, and then the message.
 */
#[CoversClass(FailureLine::class)]
final class FailureLineTest extends TestCase
{
    /** @return iterable<string, array{ConsoleException, string}> */
    public static function failuresAboutAWord(): iterable
    {
        yield 'an unknown command'  => [CommandNotFoundException::notRegistered('cache:warn'), 'cache:warn'];
        yield 'an unknown option'   => [UnknownOptionException::notDefined('lod'), '--lod'];
        yield 'an unknown shortcut' => [UnknownOptionException::notAShortcut('z'), '-z'];
        yield 'an unknown argument' => [UnknownArgumentException::notDefined('regoin'), 'regoin'];
        yield 'a surplus operand'   => [UnexpectedOperandException::beyondTheArguments('extra', 1), 'extra'];
    }

    #[DataProvider('failuresAboutAWord')]
    #[Test]
    public function theWordComesBeforeTheMessageThatLeavesItOut(ConsoleException $failure, string $word): void
    {
        self::assertSame("\"{$word}\": {$failure->getMessage()}", FailureLine::of($failure));
        self::assertStringNotContainsString($word, $failure->getMessage());
    }

    #[Test]
    public function aFailureAboutNoWordIsItsMessage(): void
    {
        $failure = InvalidSourceLocationException::lineBelowOne();

        self::assertSame($failure->getMessage(), FailureLine::of($failure));
    }

    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function aControlCharacterOfTheWordStaysText(): void
    {
        $line = FailureLine::of(CommandNotFoundException::notRegistered("x\e[2J\nok\xC3"));

        self::assertStringStartsWith('"x\u001b[2J\nok\ufffd": ', $line);
        self::assertDoesNotMatchRegularExpression('/[\x00-\x1F\x7F]/', $line);
    }
}
