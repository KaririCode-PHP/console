<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core;

use KaririCode\Console\Core\Command\HelpCommand;
use KaririCode\Console\Core\Application;
use KaririCode\Console\Core\CommandRegistry;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Exception\CommandExecutionException;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Core\Output\StreamOutput;
use KaririCode\Console\Tests\Fixture\NarrowStream;
use KaririCode\Console\Tests\Fixture\StubCommand;
use KaririCode\Contract\Exception\NotFound;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** ADR-017: the exit code of a failure comes from the application's policy. */
#[CoversClass(Application::class)]
#[CoversClass(HelpCommand::class)]
#[CoversClass(ExitCodePolicy::class)]
final class ApplicationExitCodeTest extends TestCase
{
    #[Test]
    public function conventionalIsTheDefault(): void
    {
        self::assertSame(ExitCodePolicy::Conventional, (new Application(new CommandRegistry()))->exitCodes);
    }

    #[Test]
    public function conventionalKeepsOneForAFailureOfTheApplication(): void
    {
        $output = new BufferedOutput();
        $result = self::app(ExitCodePolicy::Conventional, self::throwing(self::userNotFound()))->run('user:show', new ArgvInput([]), $output);

        self::assertSame(1, $result->toExitInt());
        self::assertSame('[CN_9002] The command "user:show" ended on an exception it did not catch.', $result->errorMessage);
    }

    #[Test]
    public function sysexitsAnswersAFailureOfTheApplicationByItsCategory(): void
    {
        $output = new BufferedOutput();
        $result = self::app(ExitCodePolicy::Sysexits, self::throwing(self::userNotFound()))->run('user:show', new ArgvInput([]), $output);

        self::assertSame(ExitCode::NoInput, $result->exitCode);
        self::assertSame(66, $result->toExitInt());
        // The text the terminal shows does not change with the policy; the
        // message of the application's exception reaches the terminal, not
        // the message of the failure, which also reaches logs (E-047).
        self::assertSame('[CN_9002] The command "user:show" ended on an exception it did not catch.', $result->errorMessage);
        self::assertStringContainsString('user 42 does not exist', $output->buffer);
    }

    #[Test]
    public function sysexitsAnswersADefectWithSoftware(): void
    {
        $exit = self::app(ExitCodePolicy::Sysexits, self::throwing(new \TypeError('null given')))
            ->dispatch(new ArgvInput(['user:show']), new BufferedOutput());

        self::assertSame(70, $exit);
    }

    #[Test]
    public function sysexitsReadsAConsoleFailureThrownByTheCommandAsItIs(): void
    {
        $failure = CommandExecutionException::threw('deploy', new \LogicException('cause'));
        $exit    = self::app(ExitCodePolicy::Sysexits, self::throwing($failure))
            ->dispatch(new ArgvInput(['user:show']), new BufferedOutput());

        self::assertSame(75, $exit, 'Runtime, not the category of its previous');
    }

    #[Test]
    public function sysexitsAnswersUsageErrorsWithSixtyFour(): void
    {
        $app = self::app(ExitCodePolicy::Sysexits, new StubCommand('user:show'));

        self::assertSame(64, $app->dispatch(new ArgvInput(['user:show', '--colour']), new BufferedOutput()), 'unknown option');
        self::assertSame(64, $app->dispatch(new ArgvInput(['user:shwo']), new BufferedOutput()), 'unknown command');
        self::assertSame(64, $app->run('help', new ArgvInput(['user:shwo']), new BufferedOutput())->toExitInt(), 'help for an unknown command');
    }

    /** A failure of Console itself is reported as it is, not wrapped in CN_9002. */
    #[Test]
    public function aConsoleFailureKeepsItsOwnMessage(): void
    {
        $output = new BufferedOutput();
        $result = self::app(ExitCodePolicy::Sysexits, new StubCommand('user:show'))->run('user:shwo', new ArgvInput([]), $output);

        self::assertSame('[CN_9001] No command is registered under that name; run "list" to see the commands.', $result->errorMessage);
        self::assertStringContainsString('"user:shwo": [CN_9001]', $output->buffer, 'the terminal shows the name the message leaves out');
    }

    #[Test]
    public function conventionalKeepsTheStatusesScriptsRelyOn(): void
    {
        $app = self::app(ExitCodePolicy::Conventional, new StubCommand('user:show'));

        self::assertSame(2, $app->dispatch(new ArgvInput(['user:show', '--colour']), new BufferedOutput()), 'unknown option');
        self::assertSame(1, $app->dispatch(new ArgvInput(['user:shwo']), new BufferedOutput()), 'unknown command');
        self::assertSame(1, $app->run('help', new ArgvInput(['user:shwo']), new BufferedOutput())->toExitInt(), 'help for an unknown command');
    }

    #[Test]
    public function sysexitsReportsInvalidReturnedByACommandAsUsage(): void
    {
        $invalid = new StubCommand('user:show', body: static fn(): ExitCode => ExitCode::Invalid);
        $retry   = new StubCommand('queue:work', body: static fn(): ExitCode => ExitCode::TempFail);

        self::assertSame(ExitCode::Usage, self::app(ExitCodePolicy::Sysexits, $invalid)->run('user:show', new ArgvInput([]), new BufferedOutput())->exitCode);
        self::assertSame(ExitCode::Invalid, self::app(ExitCodePolicy::Conventional, $invalid)->run('user:show', new ArgvInput([]), new BufferedOutput())->exitCode);
        self::assertSame(75, self::app(ExitCodePolicy::Conventional, $retry)->run('queue:work', new ArgvInput([]), new BufferedOutput())->toExitInt(), 'a code the command returns is its own');
    }

    // ── Output that cannot be written ────────────────────────────────────

    /** Regression: the exception of the error output left run(), and PHP ended with 255. */
    #[Group('fail-closed')]
    #[Test]
    public function aFailureKeepsItsStatusWhenTheErrorOutputCannotBeWritten(): void
    {
        $app    = self::app(ExitCodePolicy::Conventional, self::throwing(self::userNotFound()));
        $broken = new StreamOutput(NarrowStream::open());

        self::assertSame(1, $app->dispatch(new ArgvInput(['user:show']), $broken), 'exception of the command');
        self::assertSame(1, $app->dispatch(new ArgvInput(['user:shwo']), $broken), 'unknown command');
        self::assertSame(2, $app->dispatch(new ArgvInput(['user:show', '--colour']), $broken), 'unknown option');
        self::assertSame(
            '[CN_9002] The command "user:show" ended on an exception it did not catch.',
            $app->run('user:show', new ArgvInput([]), $broken)->errorMessage,
        );
    }

    #[Group('fail-closed')]
    #[Test]
    public function aVersionThatCannotBeWrittenIsAFailure(): void
    {
        $command = new StubCommand('user:show');
        $broken  = new StreamOutput(NarrowStream::open());

        self::assertSame(1, self::app(ExitCodePolicy::Conventional, $command)->dispatch(new ArgvInput(['--version']), $broken));
        self::assertSame(75, self::app(ExitCodePolicy::Sysexits, $command)->dispatch(new ArgvInput(['--version']), $broken));

        $full = new StreamOutput(NarrowStream::open(0, 80));   // takes nothing of the version, then the message
        self::app(ExitCodePolicy::Conventional, $command)->dispatch(new ArgvInput(['--version']), $full);
        self::assertSame("[CN_9007] Writing to the output stream failed.\n", NarrowStream::$written);
    }

    // ── Fixtures ─────────────────────────────────────────────────────────

    private static function app(ExitCodePolicy $policy, StubCommand $command): Application
    {
        $application = new Application(registry: new CommandRegistry(), exitCodes: $policy);
        $application->add($command);
        $application->add(new HelpCommand($application));

        return $application;
    }

    private static function throwing(\Throwable $failure): StubCommand
    {
        return new StubCommand('user:show', body: static fn(): ExitCode => throw $failure);
    }

    private static function userNotFound(): \Throwable
    {
        return new class ('user 42 does not exist') extends \RuntimeException implements NotFound {};
    }
}
