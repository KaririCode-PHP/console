<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Formatter;

use KaririCode\Console\Contract\OutputFormatter;

/**
 * Renders console markup into ANSI SGR sequences, or strips it.
 *
 * Built-in styles:
 *   <info>     green            <comment>  yellow
 *   <question> cyan             <e>        white on red (errors)
 *   <b>        bold             <u>        underline
 *
 * Semantics (aligned with Symfony's OutputFormatter):
 *   - Only the built-in tags are markup. Any other <…> is literal text, so
 *     usage lines (`<name>`), generics (`list<string>`) and comparisons
 *     (`a < b > c`) survive intact.
 *   - `\<` renders a literal `<` — an escape that escape() produces.
 *   - Styles nest: closing a tag restores the styles still open around it,
 *     and any style left open is reset at the end of the message so colour
 *     never bleeds into later output.
 *
 * Preconditions: messages are UTF-8; only the tags info, comment, question, e,
 * b and u are styles.
 *
 * Thread-safety: "decorated" is mutable state; format() keeps none.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Formatter\AnsiFormatter;
 *
 * $plain = new AnsiFormatter(decorated: false);
 * $customer = 'Ana <info>';
 *
 * assert($plain->format('<info>Paid</info>') === 'Paid');
 * assert($plain->format(AnsiFormatter::escape($customer)) === $customer);
 * ```
 *
 * References: ADR-011; SPEC-001 §6.3.
 *
 * @package KaririCode\Console\Core\Formatter
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class AnsiFormatter implements OutputFormatter
{
    /** Style tag → ANSI SGR opening sequence. */
    private const array STYLES = [
        'info'     => "\e[32m",
        'comment'  => "\e[33m",
        'question' => "\e[36m",
        'e'        => "\e[37;41m",
        'b'        => "\e[1m",
        'u'        => "\e[4m",
    ];

    private const string RESET = "\e[0m";

    /**
     * Follows a backslash at the end of an escaped text, which would otherwise
     * escape the tag after it. escape() leaves no other DEL in a text.
     */
    private const string TEXT_END = "\x7F";

    /** Matches an escape that escape() produces or an opening/closing tag. */
    private const string TOKEN_PATTERN = '/\\\\[<\x7F]|<(\/?)([a-z]+)>/';

    public function __construct(public bool $decorated = true) {}

    // ── Escaping ─────────────────────────────────────────────────────────

    /**
     * Makes untrusted text safe to embed in markup and to print on a terminal.
     *
     *   - `<` becomes `\<`, so the text can never open or close a style.
     *   - Control characters other than tab and line feed are shown, not
     *     executed by the terminal (CWE-150): those of ASCII, such as ESC and
     *     CR, in caret notation (`^[`, `^M`), those of the C1 range as U+FFFD.
     *     Bidirectional characters stay.
     *   - Invalid UTF-8 is scrubbed first, so the result is always valid.
     *   - A backslash at the end gets a DEL after it, which format() removes:
     *     alone, the backslash would escape the tag that follows the text. So
     *     escape a text once, and only for a message to an Output.
     */
    public static function escape(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');

        $text = preg_replace_callback(
            '/[\x00-\x08\x0B-\x1F\x7F\x{80}-\x{9F}]/u',
            callback: static fn(array $match): string => self::caretNotation($match[0]),
            subject: $text,
        ) ?? '';

        $text = str_replace('<', replace: '\\<', subject: $text);

        return str_ends_with($text, '\\') ? $text . self::TEXT_END : $text;
    }

    // ── OutputFormatter contract ─────────────────────────────────────────

    #[\Override]
    public function format(string $message): string
    {
        /** @var list<string> $open Psalm keeps the empty literal as array<never, never> and misses the pushes below (E-077). */
        $open = [];

        $formatted = preg_replace_callback(
            self::TOKEN_PATTERN,
            // A by-reference closure (not an arrow fn): the open-style stack
            // must persist across callback invocations.
            callback: function (array $match) use (&$open): string {
                return $this->renderToken($match, $open);
            },
            subject: $message,
        ) ?? $message;

        // Unclosed styles are reset so colour never leaks into later writes.
        return $this->decorated && $open !== [] ? $formatted . self::RESET : $formatted;
    }

    // ── Rendering ────────────────────────────────────────────────────────

    /**
     * @param array<array-key, string> $match
     * @param list<string>       $open  Styles currently open (innermost last).
     */
    private function renderToken(array $match, array &$open): string
    {
        if ($match[0] === '\\<') {
            return '<';
        }

        if ($match[0] === '\\' . self::TEXT_END) {
            return '\\';
        }

        $isClosing = $match[1] === '/';
        $tag       = $match[2];

        if (!isset(self::STYLES[$tag])) {
            return $match[0]; // not markup: keep the literal text
        }

        if (!$this->decorated) {
            return '';
        }

        if (!$isClosing) {
            $open[] = $tag;
            return self::STYLES[$tag];
        }

        $position = array_search($tag, haystack: array_reverse($open, preserve_keys: true), strict: true);

        if ($position === false) {
            return $match[0]; // unbalanced close: visible, never silently eaten
        }

        array_splice($open, offset: $position, length: 1);

        return self::RESET . implode('', array_map(
            static fn(string $style): string => self::STYLES[$style],
            $open,
        ));
    }

    /** `\e` → `^[`, `\r` → `^M`, DEL → `^?`; C1 controls → U+FFFD. */
    private static function caretNotation(string $char): string
    {
        // Cannot fail here: the input was scrubbed and matched as valid UTF-8.
        $code = (int) mb_ord($char, 'UTF-8');

        return match (true) {
            $code === 0x7F => '^?',
            $code < 0x20   => '^' . chr($code + 0x40),
            default        => "\u{FFFD}",
        };
    }
}
