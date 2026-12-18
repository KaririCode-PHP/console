<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Enum;

use KaririCode\Console\Exception\UnknownOptionException;
use KaririCode\Console\Exception\UnknownArgumentException;
use KaririCode\Console\Exception\UnexpectedOperandException;
use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Exception\MissingArgumentException;
use KaririCode\Console\Exception\InvalidOptionValueException;
use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Exception\InvalidArgumentValueException;
use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
use KaririCode\Console\Exception\InvalidAnswerException;
use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Exception\CommandLoaderException;
use KaririCode\Console\Exception\CommandExecutionException;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Conflict;
use KaririCode\Contract\Exception\ContainerFailure;
use KaririCode\Contract\Exception\DeadlineExceeded;
use KaririCode\Contract\Exception\NotFound;
use KaririCode\Contract\Exception\PermissionDenied;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\ResourceExhausted;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Exception\Unauthenticated;
use KaririCode\Contract\Exception\Validation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExitCodePolicy::class)]
final class ExitCodePolicyTest extends TestCase
{
    // ── Conventional (the default) ───────────────────────────────────────

    /** @return iterable<string, array{\Throwable, ExitCode}> */
    public static function conventionalFailures(): iterable
    {
        yield 'surplus operand' => [UnexpectedOperandException::beyondTheArguments(operand: 'extra', accepted: 1), ExitCode::Invalid];
        yield 'unknown argument' => [UnknownArgumentException::notDefined('env'), ExitCode::Invalid];
        yield 'missing argument' => [MissingArgumentException::notGiven('env'), ExitCode::Invalid];
        yield 'invalid argument value' => [InvalidArgumentValueException::notAnInteger('replicas'), ExitCode::Invalid];
        yield 'unknown option' => [UnknownOptionException::notDefined('lod'), ExitCode::Invalid];
        yield 'invalid option value' => [InvalidOptionValueException::notAnInteger('retries'), ExitCode::Invalid];
        yield 'unknown command' => [CommandNotFoundException::notRegistered('deploi'), ExitCode::Failure];
        yield 'invalid answer' => [InvalidAnswerException::notAnInteger(), ExitCode::Failure];
        yield 'invalid definition' => [InvalidOptionDefinitionException::globalOptionClaimed('help'), ExitCode::Failure];
        yield 'not found of the application' => [new class ('user 42') extends \RuntimeException implements NotFound {}, ExitCode::Failure];
        yield 'configuration' => [new class ('no dsn') extends \RuntimeException implements Configuration {}, ExitCode::Failure];
        yield 'no family' => [new \TypeError('null given'), ExitCode::Failure];
    }

    #[DataProvider('conventionalFailures')]
    #[Test]
    public function conventionalKeepsTwoForUsageAndOneForAnythingElse(\Throwable $failure, ExitCode $expected): void
    {
        self::assertSame($expected, ExitCodePolicy::Conventional->forFailure($failure));
    }

    #[Test]
    public function conventionalReturnsWhatTheCommandReturned(): void
    {
        foreach (ExitCode::cases() as $returned) {
            self::assertSame($returned, ExitCodePolicy::Conventional->forResult($returned));
        }
    }

    // ── Sysexits (opt-in) ────────────────────────────────────────────────

    /**
     * The CLI column of Specification ADR-001, one Throwable per category.
     *
     * @return iterable<string, array{\Throwable, ExitCode, int}>
     */
    public static function failuresByCategory(): iterable
    {
        yield 'Validation' => [new class ('bad e-mail') extends \RuntimeException implements Validation {}, ExitCode::DataError, 65];
        yield 'Protocol' => [new class ('bad frame') extends \RuntimeException implements Protocol {}, ExitCode::Usage, 64];
        yield 'NotFound' => [new class ('user 42') extends \RuntimeException implements NotFound {}, ExitCode::NoInput, 66];
        yield 'Unauthenticated' => [new class ('token expired') extends \RuntimeException implements Unauthenticated {}, ExitCode::NoPermission, 77];
        yield 'PermissionDenied' => [new class ('not an admin') extends \RuntimeException implements PermissionDenied {}, ExitCode::NoPermission, 77];
        yield 'Conflict' => [new class ('stale version') extends \RuntimeException implements Conflict {}, ExitCode::TempFail, 75];
        yield 'ResourceExhausted' => [new class ('quota') extends \RuntimeException implements ResourceExhausted {
            public ?int $retryAfterSeconds = 30;
        }, ExitCode::TempFail, 75];
        yield 'DeadlineExceeded' => [new class ('timeout') extends \RuntimeException implements DeadlineExceeded {}, ExitCode::TempFail, 75];
        yield 'Runtime' => [new class ('broker down') extends \RuntimeException implements Runtime {}, ExitCode::TempFail, 75];
        yield 'Configuration' => [new class ('no dsn') extends \RuntimeException implements Configuration {}, ExitCode::Config, 78];
        yield 'ContainerFailure' => [new class ('cycle') extends \RuntimeException implements ContainerFailure {}, ExitCode::Software, 70];
        yield 'no family' => [new \TypeError('null given'), ExitCode::Software, 70];
    }

    #[DataProvider('failuresByCategory')]
    #[Test]
    public function sysexitsAnswersWithTheCodeOfTheCategory(\Throwable $failure, ExitCode $expected, int $status): void
    {
        $exitCode = ExitCodePolicy::Sysexits->forFailure($failure);

        self::assertSame($expected, $exitCode);
        self::assertSame($status, $exitCode->exitCode());
    }

    /** @return iterable<string, array{\Throwable}> */
    public static function usageErrors(): iterable
    {
        yield 'unknown command (NotFound)' => [CommandNotFoundException::notRegistered('deploi')];
        yield 'surplus operand (Validation)' => [UnexpectedOperandException::beyondTheArguments(operand: 'extra', accepted: 1)];
        yield 'unknown argument (Validation)' => [UnknownArgumentException::notDefined('env')];
        yield 'missing argument (Validation)' => [MissingArgumentException::notGiven('env')];
        yield 'invalid argument value (Validation)' => [InvalidArgumentValueException::notAnInteger('replicas')];
        yield 'unknown option (Validation)' => [UnknownOptionException::notAShortcut('z')];
        yield 'invalid option value (Validation)' => [InvalidOptionValueException::valueMissing('env')];
    }

    /** The command line is wrong, not the data: 64, not the 65 or 66 of the family. */
    #[DataProvider('usageErrors')]
    #[Test]
    public function sysexitsReportsTheUsageErrorsOfConsoleAsUsage(\Throwable $failure): void
    {
        self::assertSame(ExitCode::Usage, ExitCodePolicy::Sysexits->forFailure($failure));
    }

    #[Test]
    public function sysexitsReadsTheFamiliesOfConsoleItsOwnFailures(): void
    {
        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure(CommandExecutionException::threw('deploy', new \LogicException('remote refused'))));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure(CommandLoaderException::directoryMissing('/app/Command')));
        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure(OutputWriteException::writeFailed()));
        self::assertSame(ExitCode::DataError, ExitCodePolicy::Sysexits->forFailure(InvalidAnswerException::notYesOrNo()));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure(InvalidArgumentDefinitionException::requiredAfterOptional('path')));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure(InvalidCommandException::classMissing('deploy', 'App\\Deploy')));
    }

    /** Two families: the fault of the server wins, so a mistake fails closed. */
    #[Test]
    public function sysexitsFailsClosedWhenAThrowableHasTwoFamilies(): void
    {
        $notFoundAndRuntime = new class ('ambiguous') extends \RuntimeException implements NotFound, Runtime {};
        $validationAndConfiguration = new class ('ambiguous') extends \RuntimeException implements Validation, Configuration {};

        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure($notFoundAndRuntime));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure($validationAndConfiguration));
    }

    #[Test]
    public function sysexitsReportsInvalidAsUsageAndKeepsEveryOtherResult(): void
    {
        self::assertSame(ExitCode::Usage, ExitCodePolicy::Sysexits->forResult(ExitCode::Invalid));

        foreach (ExitCode::cases() as $returned) {
            if ($returned !== ExitCode::Invalid) {
                self::assertSame($returned, ExitCodePolicy::Sysexits->forResult($returned));
            }
        }
    }
}
