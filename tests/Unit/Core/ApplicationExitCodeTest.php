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
use KaririCode\Console\Tests\Fixture\StubCommand;
use KaririCode\Contract\Exception\NotFound;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** ADR-017: the exit code of a failure comes from the application's policy. */
#[CoversClass(Application::class)]
#[CoversClass(HelpCommand::class)]
#[CoversClass(ExitCodePolicy::class)]
final class ApplicationExitCodeTest extends TestCase
{
    public function testConventionalIsTheDefault(): void
    {
        self::assertSame(ExitCodePolicy::Conventional, (new Application(new CommandRegistry()))->exitCodes);
    }

    public function testConventionalKeepsOneForAFailureOfTheApplication(): void
    {
        $output = new BufferedOutput();
        $result = self::app(ExitCodePolicy::Conventional, self::throwing(self::userNotFound()))->run('user:show', new ArgvInput([]), $output);

        self::assertSame(1, $result->toExitInt());
        self::assertSame('Command "user:show" failed: user 42 does not exist', $result->errorMessage);
    }

    public function testSysexitsAnswersAFailureOfTheApplicationByItsCategory(): void
    {
        $output = new BufferedOutput();
        $result = self::app(ExitCodePolicy::Sysexits, self::throwing(self::userNotFound()))->run('user:show', new ArgvInput([]), $output);

        self::assertSame(ExitCode::NoInput, $result->exitCode);
        self::assertSame(66, $result->toExitInt());
        // The text the terminal shows does not change with the policy.
        self::assertSame('Command "user:show" failed: user 42 does not exist', $result->errorMessage);
        self::assertStringContainsString('user 42 does not exist', $output->buffer);
    }

    public function testSysexitsAnswersADefectWithSoftware(): void
    {
        $exit = self::app(ExitCodePolicy::Sysexits, self::throwing(new \TypeError('null given')))
            ->dispatch(new ArgvInput(['user:show']), new BufferedOutput());

        self::assertSame(70, $exit);
    }

    public function testSysexitsReadsAConsoleFailureThrownByTheCommandAsItIs(): void
    {
        $failure = new CommandExecutionException('remote refused', 9002, new \LogicException('cause'));
        $exit    = self::app(ExitCodePolicy::Sysexits, self::throwing($failure))
            ->dispatch(new ArgvInput(['user:show']), new BufferedOutput());

        self::assertSame(75, $exit, 'Runtime, not the category of its previous');
    }

    public function testSysexitsAnswersUsageErrorsWithSixtyFour(): void
    {
        $app = self::app(ExitCodePolicy::Sysexits, new StubCommand('user:show'));

        self::assertSame(64, $app->dispatch(new ArgvInput(['user:show', '--colour']), new BufferedOutput()), 'unknown option');
        self::assertSame(64, $app->dispatch(new ArgvInput(['user:shwo']), new BufferedOutput()), 'unknown command');
        self::assertSame(64, $app->run('help', new ArgvInput(['user:shwo']), new BufferedOutput())->toExitInt(), 'help for an unknown command');
    }

    /** A failure of Console itself is reported as it is, not wrapped in 9002. */
    public function testAConsoleFailureKeepsItsOwnMessage(): void
    {
        $result = self::app(ExitCodePolicy::Sysexits, new StubCommand('user:show'))->run('user:shwo', new ArgvInput([]), new BufferedOutput());

        self::assertSame('Command "user:shwo" is not registered. Run \'list\' to see available commands.', $result->errorMessage);
    }

    public function testConventionalKeepsTheStatusesScriptsRelyOn(): void
    {
        $app = self::app(ExitCodePolicy::Conventional, new StubCommand('user:show'));

        self::assertSame(2, $app->dispatch(new ArgvInput(['user:show', '--colour']), new BufferedOutput()), 'unknown option');
        self::assertSame(1, $app->dispatch(new ArgvInput(['user:shwo']), new BufferedOutput()), 'unknown command');
        self::assertSame(1, $app->run('help', new ArgvInput(['user:shwo']), new BufferedOutput())->toExitInt(), 'help for an unknown command');
    }

    public function testSysexitsReportsInvalidReturnedByACommandAsUsage(): void
    {
        $invalid = new StubCommand('user:show', body: static fn(): ExitCode => ExitCode::Invalid);
        $retry   = new StubCommand('queue:work', body: static fn(): ExitCode => ExitCode::TempFail);

        self::assertSame(ExitCode::Usage, self::app(ExitCodePolicy::Sysexits, $invalid)->run('user:show', new ArgvInput([]), new BufferedOutput())->exitCode);
        self::assertSame(ExitCode::Invalid, self::app(ExitCodePolicy::Conventional, $invalid)->run('user:show', new ArgvInput([]), new BufferedOutput())->exitCode);
        self::assertSame(75, self::app(ExitCodePolicy::Conventional, $retry)->run('queue:work', new ArgvInput([]), new BufferedOutput())->toExitInt(), 'a code the command returns is its own');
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
