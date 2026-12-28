<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

/**
 * A usage error about the arguments of a command: an argument missing, a
 * value that cannot be read as its type, an operand beyond the arguments,
 * a name the command does not define. Application answers it with exit
 * status 2, or 64 under sysexits (ADR-017).
 *
 * Implemented by the final Validation failures
 * InvalidArgumentValueException (CN_9003), MissingArgumentException
 * (CN_9005), UnexpectedOperandException (CN_9009),
 * UnknownArgumentException (CN_9010). Since 6.0.0 it is an interface: each
 * failure is its own final class (ADR-019), and a catch of this name keeps
 * working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Enum\ExitCode;
 * use KaririCode\Console\Enum\ExitCodePolicy;
 * use KaririCode\Console\Exception\InvalidArgumentException;
 * use KaririCode\Console\ValueObject\ArgumentDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addArgument(new ArgumentDescriptor('order', 'Order number'));
 *
 * try {
 *     new ArgvInput([])->parse($definition);
 * } catch (InvalidArgumentException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert(ExitCodePolicy::Conventional->forFailure($refused) === ExitCode::Invalid);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-014, ADR-017,
 * ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.0.0
 *
 * @api
 */
interface InvalidArgumentException extends ConsoleException {}
