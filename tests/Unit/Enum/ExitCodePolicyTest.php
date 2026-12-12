<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Enum;

use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Exception\ConsoleException;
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
use PHPUnit\Framework\TestCase;

#[CoversClass(ExitCodePolicy::class)]
final class ExitCodePolicyTest extends TestCase
{
    // ── Conventional (the default) ───────────────────────────────────────

    /** @return iterable<string, array{\Throwable, ExitCode}> */
    public static function conventionalFailures(): iterable
    {
        yield 'invalid argument' => [ConsoleException::invalidArgument('env', 'unknown'), ExitCode::Invalid];
        yield 'missing argument' => [ConsoleException::missingRequiredArgument('env'), ExitCode::Invalid];
        yield 'invalid option' => [ConsoleException::invalidOption('retries', 'not an integer'), ExitCode::Invalid];
        yield 'unknown command' => [ConsoleException::commandNotFound('deploi'), ExitCode::Failure];
        yield 'not found of the application' => [new class ('user 42') extends \RuntimeException implements NotFound {}, ExitCode::Failure];
        yield 'configuration' => [new class ('no dsn') extends \RuntimeException implements Configuration {}, ExitCode::Failure];
        yield 'no family' => [new \TypeError('null given'), ExitCode::Failure];
    }

    #[DataProvider('conventionalFailures')]
    public function testConventionalKeepsTwoForUsageAndOneForAnythingElse(\Throwable $failure, ExitCode $expected): void
    {
        self::assertSame($expected, ExitCodePolicy::Conventional->forFailure($failure));
    }

    public function testConventionalReturnsWhatTheCommandReturned(): void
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
    public function testSysexitsAnswersWithTheCodeOfTheCategory(\Throwable $failure, ExitCode $expected, int $status): void
    {
        $exitCode = ExitCodePolicy::Sysexits->forFailure($failure);

        self::assertSame($expected, $exitCode);
        self::assertSame($status, $exitCode->exitCode());
    }

    /** @return iterable<string, array{\Throwable}> */
    public static function usageErrors(): iterable
    {
        yield 'unknown command (NotFound)' => [ConsoleException::commandNotFound('deploi')];
        yield 'invalid argument (Validation)' => [ConsoleException::invalidArgument('env', 'unknown')];
        yield 'missing argument (Validation)' => [ConsoleException::missingRequiredArgument('env')];
        yield 'invalid option (Validation)' => [ConsoleException::invalidOption('retries', 'not an integer')];
    }

    /** The command line is wrong, not the data: 64, not the 65 or 66 of the family. */
    #[DataProvider('usageErrors')]
    public function testSysexitsReportsTheUsageErrorsOfConsoleAsUsage(\Throwable $failure): void
    {
        self::assertSame(ExitCode::Usage, ExitCodePolicy::Sysexits->forFailure($failure));
    }

    public function testSysexitsReadsTheFamiliesOfConsoleItsOwnFailures(): void
    {
        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure(ConsoleException::executionFailed('deploy', 'remote refused')));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure(ConsoleException::loaderFailure('/app/Command', 'not a directory')));
        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure(ConsoleException::outputWriteFailure('broken pipe')));
    }

    /** Two families: the fault of the server wins, so a mistake fails closed. */
    public function testSysexitsFailsClosedWhenAThrowableHasTwoFamilies(): void
    {
        $notFoundAndRuntime = new class ('ambiguous') extends \RuntimeException implements NotFound, Runtime {};
        $validationAndConfiguration = new class ('ambiguous') extends \RuntimeException implements Validation, Configuration {};

        self::assertSame(ExitCode::TempFail, ExitCodePolicy::Sysexits->forFailure($notFoundAndRuntime));
        self::assertSame(ExitCode::Config, ExitCodePolicy::Sysexits->forFailure($validationAndConfiguration));
    }

    public function testSysexitsReportsInvalidAsUsageAndKeepsEveryOtherResult(): void
    {
        self::assertSame(ExitCode::Usage, ExitCodePolicy::Sysexits->forResult(ExitCode::Invalid));

        foreach (ExitCode::cases() as $returned) {
            if ($returned !== ExitCode::Invalid) {
                self::assertSame($returned, ExitCodePolicy::Sysexits->forResult($returned));
            }
        }
    }
}
