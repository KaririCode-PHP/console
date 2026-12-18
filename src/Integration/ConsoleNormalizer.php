<?php

declare(strict_types=1);

namespace KaririCode\Console\Integration;

use KaririCode\Console\Exception\UnsupportedRequestException;
use KaririCode\Console\Contract\CommandContext;
use KaririCode\Router\Contract\RequestNormalizer;
use KaririCode\Router\Core\NormalizedRequest;

/**
 * Gives a command run the protocol-neutral shape of kariricode/router, so
 * the console is one more protocol of ARFA 1.3 §7 next to HTTP, gRPC,
 * GraphQL, WebSocket and SSE: the method is RUN and the path is the command
 * name, `/cache:clear` for `cache:clear` (ADR-018).
 *
 *   $routes->route([ConsoleNormalizer::METHOD], '/cache:clear', ClearCache::class);
 *   $normalized = (new ConsoleNormalizer())->normalize($context); // RUN /cache:clear
 *
 * The CommandContext travels as the original request, so a handler reads
 * the input, the output and the trace ID from it.
 *
 * Preconditions: normalize() receives a request canNormalize() accepted;
 * another object fails with UnsupportedRequestException (CN_9008).
 *
 * Side effects: none; the context is carried, not changed.
 *
 * @package KaririCode\Console\Integration
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.8.0
 *
 * @api
 */
final readonly class ConsoleNormalizer implements RequestNormalizer
{
    /** The router method of every command run. */
    public const string METHOD = 'RUN';

    #[\Override]
    public function canNormalize(object $request): bool
    {
        return $request instanceof CommandContext;
    }

    /** @throws UnsupportedRequestException for an object that is not a CommandContext */
    #[\Override]
    public function normalize(object $request): NormalizedRequest
    {
        if (!$request instanceof CommandContext) {
            throw UnsupportedRequestException::notACommandContext(get_debug_type($request));
        }

        return new NormalizedRequest(method: self::METHOD, uri: '/' . $request->commandName, original: $request);
    }
}
