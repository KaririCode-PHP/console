<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Contract\Exception\Validation;

/**
 * Raised when ConsoleNormalizer receives a request that is not a console
 * CommandContext (9008).
 *
 * The router asks canNormalize() first, so it signals a caller that skipped
 * that check; ADR-018 lists the code.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.8.0
 *
 * @api
 */
final class UnsupportedRequestException extends ConsoleException implements Validation {}
