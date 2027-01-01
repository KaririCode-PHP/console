<?php

declare(strict_types=1);

namespace KaririCode\Console\Exception;

use KaririCode\Exception\ConfigurationException;

/**
 * InputMapper was asked to fill a class that does not exist, is not marked
 * #[MapInput], or declares no constructor.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-019): a kariricode/contract Configuration failure, code CN_9024
 * (ConsoleCode::InvalidMapInputTarget). Its private constructor fixes the
 * code; each named constructor states one rule.
 *
 * Preconditions: built only by its named constructors. A message names
 * only what the definition or the registry holds; what the operator typed
 * that the command does not define, and every value, are typed data on
 * the failure (E-047).
 *
 * Thread-safety: an exception belongs to the call that threw it.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Core\Input\ArrayInput;
 * use KaririCode\Console\Core\Input\InputMapper;
 * use KaririCode\Console\Exception\InvalidMapInputTargetException;
 *
 * try {
 *     InputMapper::map(stdClass::class, new ArrayInput());
 * } catch (InvalidMapInputTargetException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->className === stdClass::class);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4, E-047, E-073, E-074,
 * E-076; ADR-003, ADR-014, ADR-017, ADR-019.
 *
 * @package KaririCode\Console\Exception
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   6.0.0
 *
 * @see https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
 *
 * @api
 */
final class InvalidMapInputTargetException extends ConfigurationException implements ConsoleException
{
    /** The class InputMapper was asked to fill. */
    public private(set) string $className = '';

    /** The constructor parameter that cannot be filled; empty when the rule is about the class. */
    public private(set) string $parameter = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ConsoleCode::InvalidMapInputTarget, message: $message);
    }

    public static function classMissing(string $className): self
    {
        $failure = new self('InputMapper was asked to fill a class that does not exist.');
        $failure->className = $className;

        return $failure;
    }

    public static function notMarked(string $className): self
    {
        $failure = new self('InputMapper fills only a class marked #[MapInput].');
        $failure->className = $className;

        return $failure;
    }

    public static function noConstructor(string $className): self
    {
        $failure = new self('InputMapper fills a class through its constructor, and the class declares none.');
        $failure->className = $className;

        return $failure;
    }

    public static function variadicParameter(string $className, string $parameter): self
    {
        $failure = new self('InputMapper does not fill a variadic parameter; declare an array with isArray: true.');
        $failure->className = $className;
        $failure->parameter = $parameter;

        return $failure;
    }

    public static function unsupportedType(string $className, string $parameter): self
    {
        $failure = new self('InputMapper fills parameters that take a string, an int, a float, a bool or an array.');
        $failure->className = $className;
        $failure->parameter = $parameter;

        return $failure;
    }

    public static function notInTheDefinition(string $className, string $parameter): self
    {
        $failure = new self('The input defines no argument and no option for a required parameter of the class.');
        $failure->className = $className;
        $failure->parameter = $parameter;

        return $failure;
    }
}
