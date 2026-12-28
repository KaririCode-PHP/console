<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Runs tests/Integration/bin/demo as a real process: exit statuses and the
 * stdout/stderr split are observed exactly as a shell would see them.
 */
#[CoversNothing]
final class ConsoleProcessTest extends TestCase
{
    /** @return iterable<string, array{list<string>, int, string, string}> */
    public static function invocations(): iterable
    {
        yield 'command output on stdout' => [['greet', 'Walmir'], 0, "Hello, Walmir\n", ''];
        yield 'version flag'             => [['--version'], 0, "demo 1.0.0\n", ''];
        yield 'unknown command'          => [['nope'], 1, '', '"nope": [CN_9001] No command is registered under that name'];
        yield 'missing argument'         => [['greet'], 2, '', '[CN_9005] The required argument "name" was not given.'];
        yield 'unknown option'           => [['greet', 'x', '--loud'], 2, '', '"--loud": [CN_9011] The command defines no option of that name.'];
        yield 'surplus operand'          => [['greet', 'x', 'y'], 2, '', '"y": [CN_9009] The command line holds more operands'];
        yield 'operand after --'         => [['greet', '--', '-v'], 0, "Hello, -v\n", ''];
    }

    /** @param list<string> $arguments */
    #[DataProvider('invocations')]
    #[Test]
    public function exitStatusAndStreams(array $arguments, int $status, string $stdout, string $stderr): void
    {
        [$code, $out, $err] = self::runDemo($arguments);

        self::assertSame($status, $code);
        self::assertSame($stdout, $out);
        $stderr === '' ? self::assertSame('', $err) : self::assertStringContainsString($stderr, $err);
    }

    #[Test]
    public function machineReadableOutputStaysCleanWhenAnotherCommandFails(): void
    {
        [$code, $out] = self::runDemo(['list', '--format=json']);

        self::assertSame(0, $code);
        self::assertIsArray(json_decode($out, true, flags: JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString("\e[", $out, 'pipes are not TTYs: no ANSI');
    }

    /** @return iterable<string, array{list<string>, int, int}> */
    public static function fullDevices(): iterable
    {
        yield 'result of a command'      => [['greet', 'Walmir'], 1, 1];
        yield 'version'                  => [['--version'], 1, 1];
        yield 'error of an unknown name' => [['nope'], 2, 1];
        yield 'error of a wrong option'  => [['greet', 'x', '--loud'], 2, 2];
    }

    /**
     * @param list<string> $arguments
     * @param int          $descriptor The stream that has no room: 1 or 2.
     */
    #[DataProvider('fullDevices')]
    #[Group('fail-closed')]
    #[RequiresOperatingSystemFamily('Linux')]
    #[Test]
    public function aStreamWithoutRoomGivesTheStatusOfAFailure(array $arguments, int $descriptor, int $status): void
    {
        [$code, $out, $err] = self::runDemo($arguments, [$descriptor => ['file', '/dev/full', 'w']]);

        self::assertSame($status, $code);
        self::assertSame('', $out);
        self::assertSame($descriptor === 1 ? "[CN_9007] Writing to the output stream failed.\n" : '', $err);
    }

    /**
     * @param list<string>                        $arguments
     * @param array<int, array{string, string, string}> $streams Take the place of the pipes.
     * @return array{int, string, string}
     */
    private static function runDemo(array $arguments, array $streams = []): array
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/bin/demo', ...$arguments],
            $streams + [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['PATH' => (string) getenv('PATH')],
        );
        self::assertIsResource($process);

        $stdout = isset($pipes[1]) ? (string) stream_get_contents($pipes[1]) : '';
        $stderr = isset($pipes[2]) ? (string) stream_get_contents($pipes[2]) : '';

        return [proc_close($process), $stdout, $stderr];
    }
}
