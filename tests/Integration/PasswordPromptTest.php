<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Integration;

use KaririCode\Console\Core\Prompt\Prompter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Drives Prompter::password() through a real pseudo-terminal: the terminal
 * must not echo the secret, and its settings must be restored afterwards.
 */
#[CoversClass(Prompter::class)]
#[RequiresOperatingSystemFamily('Linux')]
#[Group('security')]
final class PasswordPromptTest extends TestCase
{
    #[Test]
    public function secretIsNotEchoedAndTerminalIsRestored(): void
    {
        [$process, $pipes] = self::promptOnATerminal((string) getenv('PATH'));

        $seen = self::readUntil($pipes[1], '/> /');            // prompt shown: echo is now off
        fwrite($pipes[0], "s3cret-value\n");
        $seen = self::readUntil($pipes[1], '/restored=(yes|no)/', $seen);
        proc_close($process);

        self::assertStringContainsString('length=12', $seen, 'the child read the whole secret');
        self::assertStringNotContainsString('s3cret-value', $seen, 'the terminal echoed the secret');
        self::assertStringContainsString('restored=yes', $seen);
    }

    /** A user, or a script such as expect, answers as soon as the prompt appears. */
    #[Group('fail-closed')]
    #[Test]
    public function theEchoIsOffBeforeThePromptAppears(): void
    {
        $stty = trim((string) shell_exec('command -v stty'));
        $slow = sys_get_temp_dir() . '/kc-stty-' . bin2hex(random_bytes(6));
        mkdir($slow);
        file_put_contents($slow . '/stty', "#!/bin/sh\nsleep 0.2\nexec {$stty} \"$@\"\n");
        chmod($slow . '/stty', 0o755);

        try {
            [$process, $pipes] = self::promptOnATerminal($slow . ':' . getenv('PATH'));
            $seen = self::readUntil($pipes[1], '/Token/');
            fwrite($pipes[0], "s3cret-value\n");
            $seen = self::readUntil($pipes[1], '/restored=(yes|no)/', $seen);
            proc_close($process);
        } finally {
            unlink($slow . '/stty');
            rmdir($slow);
        }

        self::assertStringContainsString('length=12 restored=yes', $seen);
        self::assertStringNotContainsString('s3cret-value', $seen, 'the terminal echoed the secret');
    }

    /** Without stty the terminal would show the secret, so the prompt refuses to read it. */
    #[Group('fail-closed')]
    #[Test]
    public function aTerminalThatCannotHideTheSecretIsRefused(): void
    {
        [$process, $pipes] = self::promptOnATerminal('/nonexistent');

        $seen = self::readUntil($pipes[1], '/HiddenInputUnavailableException|length=/');
        fwrite($pipes[0], "\n"); // ends the read of a prompt that did not refuse
        $seen = self::readUntil($pipes[1], '/HiddenInputUnavailableException|length=/', $seen);
        proc_close($process);

        self::assertStringContainsString('HiddenInputUnavailableException', $seen);
        self::assertStringNotContainsString('length=', $seen, 'the prompt read a secret that the terminal shows');
    }

    /** @return iterable<string, array{int, string}> the signal, and the status that the shell sees */
    public static function endings(): iterable
    {
        yield 'Ctrl+C' => [2, 'status=130'];
        yield 'SIGTERM' => [15, 'status=143'];
    }

    /** The process ends by the signal, as it did, and the terminal shows again what is typed. */
    #[Group('fail-closed')]
    #[Test]
    #[RequiresPhpExtension('pcntl')]
    #[RequiresPhpExtension('posix')]
    #[DataProvider('endings')]
    public function aSignalThatEndsTheProcessLeavesTheEchoOn(int $signal, string $status): void
    {
        [$process, $pipes] = self::onATerminal(['sh', '-c', '"$0" "$@"; echo "status=$?"; stty -a | tr " ;" "\n\n" | grep -E "^-?echo$"; echo done', PHP_BINARY, __DIR__ . '/bin/password'], (string) getenv('PATH'));
        $seen = self::readUntil($pipes[1], '/pid=\d+.*> /s');

        self::assertSame(1, preg_match('/pid=(\d+)/', $seen, $match));
        posix_kill((int) ($match[1] ?? 0), $signal);
        $seen = self::readUntil($pipes[1], '/done/', $seen);
        proc_close($process);

        self::assertStringContainsString($status, $seen);
        self::assertMatchesRegularExpression('/^echo\s*$/m', $seen, 'the terminal still hides what is typed');
    }

    /** @return array{resource, array<int, resource>} the process and its pipes */
    private static function promptOnATerminal(string $path): array
    {
        return self::onATerminal([PHP_BINARY, '-d', 'display_errors=1', __DIR__ . '/bin/password'], $path);
    }

    /**
     * @param list<string> $command
     *
     * @return array{resource, array<int, resource>} the process and its pipes
     */
    private static function onATerminal(array $command, string $path): array
    {
        $process = @proc_open(
            $command,
            [0 => ['pty'], 1 => ['pty'], 2 => ['pty']],
            $pipes,
            null,
            ['PATH' => $path, 'TERM' => 'xterm'],
        );

        if (!is_resource($process)) {
            self::markTestSkipped('This PHP build cannot allocate a pseudo-terminal.');
        }

        stream_set_blocking($pipes[1], false);

        return [$process, $pipes];
    }

    /** @param resource $stream */
    private static function readUntil($stream, string $pattern, string $buffer = '', float $timeout = 5.0): string
    {
        $deadline = microtime(true) + $timeout;

        while (preg_match($pattern, $buffer) !== 1 && microtime(true) < $deadline) {
            $chunk   = @fread($stream, 8192);
            $buffer .= is_string($chunk) ? $chunk : '';
            usleep(10_000);
        }

        return $buffer;
    }
}
