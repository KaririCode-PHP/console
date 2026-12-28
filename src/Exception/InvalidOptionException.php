<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

/**
 * A usage error about the options of a command: an option or a shortcut
 * the command does not define, a value where none is taken, none where one
 * is needed, or one that cannot be read as its type. Application answers
 * it with exit status 2, or 64 under sysexits (ADR-017).
 *
 * Implemented by the final Validation failures InvalidOptionValueException
 * (CN_9004), UnknownOptionException (CN_9011). Since 6.0.0 it is an
 * interface: each failure is its own final class (ADR-019), and a catch of
 * this name keeps working.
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
 * use KaririCode\Console\Exception\InvalidOptionException;
 * use KaririCode\Console\ValueObject\OptionDescriptor;
 *
 * $definition = new ConcreteInputDefinition();
 * $definition->addOption(new OptionDescriptor('force', 'Skip checks', acceptsValue: false));
 *
 * try {
 *     new ArgvInput(['--forse'])->parse($definition);
 * } catch (InvalidOptionException $e) {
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
interface InvalidOptionException extends ConsoleException {}
