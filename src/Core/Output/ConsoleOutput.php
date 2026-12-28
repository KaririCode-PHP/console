<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Output;

use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Enum\Verbosity;

/**
 * Default CLI output: regular text to STDOUT, diagnostics to STDERR.
 *
 * Composes two StreamOutputs instead of extending one (composition over
 * inheritance — Specification 4.8.1 §18). Keeping errors on STDERR means
 * `app list --format=json | jq` never receives an error message as JSON
 * input (POSIX: diagnostics belong on standard error).
 *
 *   $output = new ConsoleOutput();
 *   $output->writeln('<info>done</info>');
 *   $output->errorOutput->writeln('<e>failed</e>');
 *
 * Preconditions: STDOUT and STDERR can be opened.
 *
 * Thread-safety: the process streams are shared: concurrent writers interleave.
 *
 * Side effects: writes to STDOUT and STDERR.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Output\ConsoleOutput;
 * use KaririCode\Console\Enum\Verbosity;
 *
 * $output = new ConsoleOutput(decorated: false);
 * $output->verbosity = Verbosity::Verbose;
 * $output->writeln('Importing orders');
 *
 * assert($output->errorOutput->verbosity === Verbosity::Verbose);
 * ```
 *
 * References: SPEC-001 §6.2.
 *
 * @package KaririCode\Console\Core\Output
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
final class ConsoleOutput implements Output
{
    private readonly StreamOutput $stdout;

    /** STDERR sink; verbosity and decoration are kept in sync with stdout. */
    public readonly Output $errorOutput;

    public Verbosity $verbosity {
        get => $this->stdout->verbosity;
        set {
            $this->stdout->verbosity      = $value;
            $this->errorOutput->verbosity = $value;
        }
    }

    public bool $decorated {
        get => $this->stdout->decorated;
        set {
            $this->stdout->decorated      = $value;
            $this->errorOutput->decorated = $value;
        }
    }

    /**
     * @param bool|null $decorated Null auto-detects per stream (TTY, NO_COLOR).
     */
    public function __construct(Verbosity $verbosity = Verbosity::Normal, ?bool $decorated = null)
    {
        $this->stdout      = new StreamOutput(self::openStream('STDOUT', 'php://stdout'), $verbosity);
        $this->errorOutput = new StreamOutput(self::openStream('STDERR', 'php://stderr'), $verbosity);

        if ($decorated !== null) {
            $this->decorated = $decorated;
        }
    }

    /**
     * The CLI SAPI predefines STDOUT/STDERR; other SAPIs must open them.
     *
     * @return resource
     *
     * @throws OutputWriteException when the stream cannot be opened
     */
    private static function openStream(string $constant, string $url): mixed
    {
        /** @var mixed $stream Psalm reports a mixed assignment without it; constant() returns mixed, checked below (E-077). */
        $stream = \defined($constant) ? \constant($constant) : @fopen($url, 'w');

        return is_resource($stream) ? $stream : throw OutputWriteException::cannotOpen($url);
    }

    #[\Override]
    public function write(string $message, Verbosity $verbosity = Verbosity::Normal): void
    {
        $this->stdout->write($message, $verbosity);
    }

    #[\Override]
    public function writeln(string $message = '', Verbosity $verbosity = Verbosity::Normal): void
    {
        $this->stdout->writeln($message, $verbosity);
    }

    #[\Override]
    public function newLine(int $count = 1): void
    {
        $this->stdout->newLine($count);
    }
}
