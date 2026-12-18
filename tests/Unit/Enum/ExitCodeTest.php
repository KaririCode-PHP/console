<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Enum;

use KaririCode\Console\Enum\ExitCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExitCode::class)]
final class ExitCodeTest extends TestCase
{
    #[Test]
    public function exitCodeValues(): void
    {
        self::assertSame(0, ExitCode::Success->exitCode());
        self::assertSame(1, ExitCode::Failure->exitCode());
        self::assertSame(2, ExitCode::Invalid->exitCode());
    }

    /** sysexits(3): the values of <sysexits.h> since 4.0BSD. */
    #[Test]
    public function sysexitsCasesCarryTheirBsdValuesBothWays(): void
    {
        $values = [
            64 => ExitCode::Usage,
            65 => ExitCode::DataError,
            66 => ExitCode::NoInput,
            70 => ExitCode::Software,
            75 => ExitCode::TempFail,
            77 => ExitCode::NoPermission,
            78 => ExitCode::Config,
        ];

        foreach ($values as $value => $case) {
            self::assertSame($value, $case->exitCode());
            self::assertSame($case, ExitCode::fromInt($value));
            self::assertFalse($case->isSuccess());
        }

        self::assertCount(10, ExitCode::cases());
    }

    #[Test]
    public function fromIntMapsZeroToSuccess(): void
    {
        self::assertSame(ExitCode::Success, ExitCode::fromInt(0));
    }

    #[Test]
    public function fromIntMapsOneToFailure(): void
    {
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(1));
    }

    #[Test]
    public function fromIntMapsTwoToInvalidAndAnyOtherFailureToFailure(): void
    {
        // Only 2 means "invalid usage"; every other non-zero status is a failure.
        self::assertSame(ExitCode::Invalid, ExitCode::fromInt(2));
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(3));
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(130));
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(-1));
        // sysexits codes the enum has no case for stay failures.
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(69));
        self::assertSame(ExitCode::Failure, ExitCode::fromInt(74));
    }

    #[Test]
    public function isSuccessReturnsTrueOnlyForSuccess(): void
    {
        self::assertTrue(ExitCode::Success->isSuccess());
        self::assertFalse(ExitCode::Failure->isSuccess());
        self::assertFalse(ExitCode::Invalid->isSuccess());
    }
}
