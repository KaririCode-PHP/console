<?php

declare(strict_types=1);

namespace KaririCode\Console\ValueObject;

use KaririCode\Console\Exception\InvalidSourceLocationException;

/**
 * Position of a diagnostic in a source file (1-based line and column).
 *
 *   $diagnostics->diagnostic(Severity::Error, 'Missing strict_types', new SourceLocation('src/Foo.php', line: 3));
 *
 * @package KaririCode\Console\ValueObject
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.3.0
 *
 * @api
 */
final readonly class SourceLocation
{
    /**
     * @throws InvalidSourceLocationException when line/column are not 1-based, or a
     *         column is given without a line
     */
    public function __construct(
        public string $file,
        public ?int $line = null,
        public ?int $column = null,
    ) {
        if ($line !== null && $line < 1) {
            throw InvalidSourceLocationException::lineBelowOne();
        }

        if ($column !== null && $line === null) {
            throw InvalidSourceLocationException::columnWithoutLine();
        }

        if ($column !== null && $column < 1) {
            throw InvalidSourceLocationException::columnBelowOne();
        }
    }
}
