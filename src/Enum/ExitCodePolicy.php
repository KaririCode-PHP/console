<?php

declare(strict_types=1);

namespace KaririCode\Console\Enum;

use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Exception\InvalidArgumentException;
use KaririCode\Console\Exception\InvalidOptionException;
use KaririCode\Exception\Category;

/**
 * How Application turns a failure into an exit code: the encoding of the
 * protocol-agnostic error model for the command line (KaririCode
 * Specification ADR-001, decision 5; ADR-017).
 *
 * Conventional is the default and keeps the statuses scripts rely on: a
 * usage error exits 2, any other failure 1. Sysexits is opt-in and answers
 * by the failure's category, as kariricode/exception classifies it, with
 * the codes of sysexits(3):
 *
 *   Validation                                     65  EX_DATAERR
 *   Protocol                                       64  EX_USAGE
 *   NotFound                                       66  EX_NOINPUT
 *   Unauthenticated, PermissionDenied              77  EX_NOPERM
 *   Conflict, ResourceExhausted, DeadlineExceeded,
 *   Runtime                                        75  EX_TEMPFAIL
 *   Configuration                                  78  EX_CONFIG
 *   ContainerFailure, a Throwable with no family   70  EX_SOFTWARE
 *
 * Under Sysexits a usage error of Console itself (an unknown command, an
 * unknown option, a missing or surplus argument, a value that does not
 * convert) exits 64, and so does ExitCode::Invalid returned by a command:
 * the command line, not the data, is wrong.
 *
 * Preconditions: forFailure() reads the type of the Throwable only, never
 * its message.
 *
 * Thread-safety: enum cases are immutable singletons; no method keeps state.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\Enum\ExitCodePolicy;
 *
 * assert(ExitCodePolicy::Sysexits->forFailure(new TypeError()) === ExitCode::Software);
 * assert(ExitCodePolicy::Conventional->forFailure(new TypeError()) === ExitCode::Failure);
 * assert(ExitCodePolicy::Sysexits->forResult(ExitCode::Invalid) === ExitCode::Usage);
 * ```
 *
 * References: sysexits(3) (4.0BSD); KaririCode Specification ADR-001;
 * kariricode/exception ADR-005 (Category).
 *
 * @package KaririCode\Console\Enum
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.7.0
 *
 * @api
 */
enum ExitCodePolicy
{
    /** 0, 1 and 2, the statuses scripts already rely on. */
    case Conventional;

    /** The sysexits(3) code of each category (Specification ADR-001). */
    case Sysexits;

    // ── Encoding ─────────────────────────────────────────────────────────

    /** The exit code of a failure Application caught. */
    public function forFailure(\Throwable $failure): ExitCode
    {
        return match ($this) {
            self::Conventional => self::isUsageError($failure) ? ExitCode::Invalid : ExitCode::Failure,
            self::Sysexits     => self::isUsageError($failure) || $failure instanceof CommandNotFoundException
                ? ExitCode::Usage
                : self::sysexitOf(Category::of($failure)),
        };
    }

    /** The exit code of what a command returned: Sysexits reports Invalid as Usage. */
    public function forResult(ExitCode $returned): ExitCode
    {
        return $this === self::Sysexits && $returned === ExitCode::Invalid ? ExitCode::Usage : $returned;
    }

    // ── Internals ────────────────────────────────────────────────────────

    private static function isUsageError(\Throwable $failure): bool
    {
        return $failure instanceof InvalidArgumentException || $failure instanceof InvalidOptionException;
    }

    /** The CLI column of the matrix of Specification ADR-001. */
    private static function sysexitOf(Category $category): ExitCode
    {
        return match ($category) {
            Category::Validation        => ExitCode::DataError,
            Category::Protocol          => ExitCode::Usage,
            Category::NotFound          => ExitCode::NoInput,
            Category::Unauthenticated,
            Category::PermissionDenied  => ExitCode::NoPermission,
            Category::Conflict,
            Category::ResourceExhausted,
            Category::DeadlineExceeded,
            Category::Runtime           => ExitCode::TempFail,
            Category::Configuration     => ExitCode::Config,
            Category::ContainerFailure,
            Category::Internal          => ExitCode::Software,
        };
    }
}
