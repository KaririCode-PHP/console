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
 * Thread-safety: keeps no state; safe to share.
 *
 * Side effects: none; the context is carried, not changed.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Contract\Command;
 * use KaririCode\Console\Contract\Input;
 * use KaririCode\Console\Contract\InputDefinition;
 * use KaririCode\Console\Contract\Output;
 * use KaririCode\Console\Core\ConcreteCommandContext;
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Output\NullOutput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\Integration\ConsoleNormalizer;
 * use KaririCode\Console\ValueObject\TraceId;
 *
 * $command = new class implements Command {
 *     public string $name = 'cache:clear';
 *     public string $description = 'Sends new orders to the warehouse';
 *
 *     public function configure(InputDefinition $definition): void {}
 *
 *     public function execute(Input $input, Output $output): ExitCode
 *     {
 *         return ExitCode::Success;
 *     }
 * };
 * $context = new ConcreteCommandContext(
 *     'cache:clear', new ArrayInput(), new NullOutput(), $command, TraceId::generate(),
 * );
 *
 * $request = new ConsoleNormalizer()->normalize($context);
 *
 * assert($request->method === 'RUN' && $request->uri === '/cache:clear');
 * ```
 *
 * References: ADR-018; SPEC-001 §14.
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
