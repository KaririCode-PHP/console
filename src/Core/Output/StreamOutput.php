<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Output;

use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Exception\InvalidStreamException;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Contract\OutputFormatter;
use KaririCode\Console\Enum\Verbosity;
use KaririCode\Console\Core\Formatter\AnsiFormatter;

/**
 * Output that writes formatted text to a single PHP stream.
 *
 * Colour is enabled automatically only when the stream is an interactive
 * terminal and the user has not opted out (see supportsColor()).
 *
 * Preconditions: the stream is open and writable; colour is used only when it
 * is a terminal. When a non-blocking stream is full, as STDOUT in a terminal can
 * be once STDIN is non-blocking, write() waits for the reader, as echo does. A
 * stream filter or wrapper has to report the bytes it took.
 *
 * Thread-safety: not safe to share between concurrent writers.
 *
 * Side effects: writes to its stream (fwrite).
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Output\StreamOutput;
 *
 * $stream = fopen('php://memory', 'w+');
 * $output = new StreamOutput($stream);
 * $output->writeln('<info>Order A-1001 paid</info>');
 *
 * assert(stream_get_contents($stream, offset: 0) === "Order A-1001 paid\n");
 * ```
 *
 * References: ADR-011; SPEC-001 §6.4.
 *
 * @package KaririCode\Console\Core\Output
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class StreamOutput implements Output
{
    /** @var resource */
    private readonly mixed $stream;

    private readonly OutputFormatter $formatter;

    public bool $decorated {
        get => $this->formatter->decorated;
        set {
            $this->formatter->decorated = $value;
        }
    }

    /** A single-stream output reports diagnostics on itself. */
    public Output $errorOutput {
        get => $this;
    }

    /**
     * @param mixed $stream An open, writable stream resource (resources cannot be typed).
     *
     * @throws InvalidStreamException when $stream is not an open stream resource
     */
    public function __construct(
        mixed $stream,
        public Verbosity $verbosity = Verbosity::Normal,
        ?OutputFormatter $formatter = null,
    ) {
        if (!is_resource($stream) || get_resource_type($stream) !== 'stream') {
            throw InvalidStreamException::notAnOpenStream();
        }

        $this->stream    = $stream;
        $this->formatter = $formatter ?? new AnsiFormatter(self::supportsColor($stream));
    }

    // ── Output contract ──────────────────────────────────────────────────

    /** @throws OutputWriteException when the stream does not take the whole message: a closed pipe, a full disk */
    #[\Override]
    public function write(string $message, Verbosity $verbosity = Verbosity::Normal): void
    {
        if (!$this->verbosity->isAtLeast($verbosity)) {
            return;
        }

        $rest = $this->formatter->format($message);

        while ($rest !== '') {
            $position = @ftell($this->stream);
            $written  = @fwrite($this->stream, $rest);

            if ($written === 0 && $this->isFull($position)) {
                usleep(1_000); // the reader is slower than the command

                continue;
            }

            if ($written === false || $written === 0) {
                throw OutputWriteException::writeFailed();
            }

            $rest = substr($rest, $written);
        }
    }

    /**
     * Whether a write took nothing because a non-blocking stream is full. When
     * its position moved, the stream has the text and a filter did not report
     * it: writing it again would have no end.
     */
    private function isFull(int|false $position): bool
    {
        return @ftell($this->stream) === $position && @stream_get_meta_data($this->stream)['blocked'] === false;
    }

    #[\Override]
    public function writeln(string $message = '', Verbosity $verbosity = Verbosity::Normal): void
    {
        $this->write($message . "\n", $verbosity);
    }

    #[\Override]
    public function newLine(int $count = 1): void
    {
        if ($count > 0) {
            $this->write(str_repeat("\n", $count));
        }
    }

    // ── Capability detection ─────────────────────────────────────────────

    /**
     * Decides whether ANSI colour should be emitted on $stream.
     *
     * Order of precedence:
     *   1. NO_COLOR set and non-empty → never (https://no-color.org).
     *   2. TERM=dumb → never (terminals without escape support, e.g. Emacs).
     *   3. Windows → only when the console has VT100 processing enabled.
     *   4. Otherwise → only when the stream is a TTY (not a pipe or file).
     *
     * @param resource $stream
     */
    private static function supportsColor(mixed $stream): bool
    {
        $noColor = getenv('NO_COLOR');

        if (($noColor !== false && $noColor !== '') || getenv('TERM') === 'dumb') {
            return false;
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            return \function_exists('sapi_windows_vt100_support') && @sapi_windows_vt100_support($stream);
        }

        return @stream_isatty($stream);
    }
}
