<?php

declare(strict_types=1);

namespace KaririCode\Console\Enum;

/**
 * POSIX process exit codes for command results.
 *
 * Pure enum (Specification 4.8.1 §10: pure by default; E-003 reserves backing for external contracts).
 * Integer values are resolved via exitCode() for use in posix_exit().
 *
 * Success, Failure and Invalid are the statuses scripts already rely on
 * (0, 1, 2). The other cases are the sysexits(3) statuses of the
 * protocol-agnostic error model (KaririCode Specification ADR-001): a
 * command may return them itself, and Application returns them for the
 * failures it catches when its ExitCodePolicy is Sysexits (ADR-017).
 *
 * POSIX refs: exit(3), sysexits.h (4.0BSD); ARFA 1.3 P1.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable; safe to share between fibers and threads.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Enum\ExitCode;
 *
 * assert(ExitCode::DataError->exitCode() === 65);
 * assert(ExitCode::fromInt(0)->isSuccess());
 * assert(ExitCode::fromInt(99) === ExitCode::Failure);
 * ```
 *
 * References: ADR-002, ADR-017.
 *
 * @package KaririCode\Console\Enum
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
enum ExitCode
{
    /** Command completed without errors. */
    case Success;

    /** Command failed due to a general error. */
    case Failure;

    /**
     * Input was syntactically or semantically invalid.
     * Maps to EX_USAGE (64) in sysexits.h conventions; simplified to 2
     * for shell-script compatibility.
     */
    case Invalid;

    /** EX_USAGE (64): the command was used incorrectly (a bad flag, a wrong number of arguments). */
    case Usage;

    /** EX_DATAERR (65): the input data was incorrect (a validation failure). */
    case DataError;

    /** EX_NOINPUT (66): something the caller named does not exist or cannot be read. */
    case NoInput;

    /** EX_SOFTWARE (70): an internal software error (a defect, a container failure). */
    case Software;

    /** EX_TEMPFAIL (75): a temporary failure; the caller is invited to retry later. */
    case TempFail;

    /** EX_NOPERM (77): the caller is not authenticated or may not perform the operation. */
    case NoPermission;

    /** EX_CONFIG (78): something was found unconfigured or misconfigured. */
    case Config;

    // ── Value accessor ───────────────────────────────────────────────────

    /**
     * Returns the integer code passed to exit() or returned from main().
     */
    public function exitCode(): int
    {
        return match ($this) {
            self::Success      => 0,
            self::Failure      => 1,
            self::Invalid      => 2,
            self::Usage        => 64,
            self::DataError    => 65,
            self::NoInput      => 66,
            self::Software     => 70,
            self::TempFail     => 75,
            self::NoPermission => 77,
            self::Config       => 78,
        };
    }

    // ── Factory ──────────────────────────────────────────────────────────

    public static function fromInt(int $code): self
    {
        return match ($code) {
            0       => self::Success,
            2       => self::Invalid,
            64      => self::Usage,
            65      => self::DataError,
            66      => self::NoInput,
            70      => self::Software,
            75      => self::TempFail,
            77      => self::NoPermission,
            78      => self::Config,
            default => self::Failure, // any other non-zero status is a failure (POSIX)
        };
    }

    public function isSuccess(): bool
    {
        return $this === self::Success;
    }
}
