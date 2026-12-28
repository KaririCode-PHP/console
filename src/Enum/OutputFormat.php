<?php

declare(strict_types=1);

namespace KaririCode\Console\Enum;

/**
 * Rendering format for commands that support multiple output modes.
 *
 * Pure enum (Specification 4.8.1 §10: pure by default; E-003 reserves backing for external contracts).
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
 * use KaririCode\Console\Enum\OutputFormat;
 *
 * assert(OutputFormat::parse('JSON') === OutputFormat::Json);
 * assert(OutputFormat::parse('yaml') === null);
 * ```
 *
 * References: SPEC-001 §10.
 *
 * @package KaririCode\Console\Enum
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
enum OutputFormat
{
    case Table;
    case Json;
    case Plain;

    // ── Parsing ──────────────────────────────────────────────────────────

    /**
     * Parses a user-supplied format name; null when unrecognised, so callers
     * reject typos (fail closed) instead of silently falling back to Table.
     */
    public static function parse(string $value): ?self
    {
        return match (strtolower(trim($value))) {
            'table' => self::Table,
            'json'  => self::Json,
            'plain' => self::Plain,
            default => null,
        };
    }
}
