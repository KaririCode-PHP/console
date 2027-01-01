<?php

declare(strict_types=1);

namespace KaririCode\Console\Core\Input;

use KaririCode\Console\Attribute\Argument;
use KaririCode\Console\Attribute\MapInput;
use KaririCode\Console\Attribute\Option;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\InputDefinition;
use KaririCode\Console\Exception\InvalidArgumentValueException;
use KaririCode\Console\Exception\InvalidMapInputTargetException;
use KaririCode\Console\Exception\InvalidOptionValueException;
use KaririCode\Console\Exception\MissingArgumentException;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;

/**
 * Gives a command its input as one typed, readonly object, so it does not read
 * and convert each argument and option by hand.
 *
 * The constructor signature is read via reflection, all argument/option
 * values are collected, and the DTO is built with a single
 * `new $class(...$values)`. Because nothing is assigned after
 * construction, the DTO can be a final readonly class (a DPO — Specification 4.8.1
 * §5.1). For comparison, Symfony 7.4's #[MapInput] populates public
 * properties of the DTO.
 *
 * The command still declares its input: call registerInto() from
 * configure() to add the DTO's #[Argument]/#[Option] parameters.
 *
 * Preconditions: the class is marked #[MapInput] and has a constructor, whose
 * parameters are of the types string, int, float, bool or array and not
 * variadic; the input is parsed.
 *
 * Thread-safety: static methods without state.
 *
 * Side effects: registerInto() adds to the definition; map() runs the class
 * constructor.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Console\Attribute\Argument;
 * use KaririCode\Console\Attribute\MapInput;
 * use KaririCode\Console\Attribute\Option;
 * use KaririCode\Console\Core\ConcreteInputDefinition;
 * use KaririCode\Console\Core\Input\ArgvInput;
 * use KaririCode\Console\Core\Input\InputMapper;
 *
 * #[MapInput]
 * final readonly class RefundInput
 * {
 *     public function __construct(
 *         #[Argument] public string $order,
 *         #[Option] public int $cents = 0,
 *     ) {}
 * }
 *
 * $definition = new ConcreteInputDefinition();
 * InputMapper::registerInto(RefundInput::class, $definition);
 * $input = new ArgvInput(['A-1001', '--cents=990']);
 * $input->parse($definition);
 *
 * assert(InputMapper::map(RefundInput::class, $input)->cents === 990);
 * ```
 *
 * References: ADR-004; SPEC-001 §5.4.
 *
 * @package KaririCode\Console\Core\Input
 * @author  Walmir Silva <walmir.silva@kariricode.org>
 * @license MIT
 * @since   4.1.0
 *
 * @api
 */
final class InputMapper
{
    // ── Public API ───────────────────────────────────────────────────────

    /**
     * Hydrates a DTO class from the parsed Input.
     *
     * @template T of object
     * @param class-string<T> $dtoClass
     * @return T
     *
     * @throws InvalidMapInputTargetException when $dtoClass does not exist, is not marked #[MapInput], declares no
     *                                        constructor or has a parameter that cannot be filled
     * @throws InvalidArgumentValueException when an argument's value cannot represent its parameter's type
     * @throws InvalidOptionValueException when an option's value cannot represent its parameter's type, or an option is
     *                                     not given and its parameter has neither a default nor a nullable type
     * @throws MissingArgumentException when an argument is not given and its parameter needs a value
     * @throws \ReflectionException
     */
    public static function map(string $dtoClass, Input $input): object
    {
        self::assertIsMapInputTarget($dtoClass);

        $reflection = new \ReflectionClass($dtoClass);
        $constructor = $reflection->getConstructor()
            ?? throw InvalidMapInputTargetException::noConstructor($dtoClass);

        $args = array_map(
            static function (\ReflectionParameter $param) use ($dtoClass, $input): mixed {
                self::assertIsFillable($param, $dtoClass);

                return self::resolveParameter($param, $input) ?? ($param->allowsNull() ? null : self::refuseMissing(param: $param, input: $input, dtoClass: $dtoClass));
            },
            $constructor->getParameters(),
        );

        return $reflection->newInstanceArgs($args);
    }

    /**
     * Registers all #[Argument] and #[Option] parameters from $dtoClass
     * into $definition. Call it from the command's configure().
     *
     * @template T of object
     * @param class-string<T> $dtoClass
     *
     * @throws InvalidMapInputTargetException when a parameter is variadic or takes none of the types of map()
     */
    public static function registerInto(string $dtoClass, InputDefinition $definition): void
    {
        $reflection = new \ReflectionClass($dtoClass);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return;
        }

        foreach ($constructor->getParameters() as $param) {
            self::assertIsFillable($param, $dtoClass);
            $argAttrs = $param->getAttributes(Argument::class);
            $optAttrs = $param->getAttributes(Option::class);

            if ($argAttrs !== []) {
                $attr = $argAttrs[0]->newInstance();
                $definition->addArgument(new ArgumentDescriptor(
                    name: $attr->name ?? $param->getName(),
                    description: $attr->description,
                    required: !$param->isOptional(),
                    default: $param->isOptional() ? ($param->getDefaultValue() ?? null) : null,
                    isArray: $attr->isArray,
                ));
            } elseif ($optAttrs !== []) {
                $attr = $optAttrs[0]->newInstance();
                $definition->addOption(new OptionDescriptor(
                    name: $attr->name ?? $param->getName(),
                    description: $attr->description,
                    shortcut: $attr->shortcut,
                    default: $param->isOptional() ? $param->getDefaultValue() : $attr->default,
                    acceptsValue: $attr->acceptsValue,
                    isArray: $attr->isArray,
                ));
            }
        }
    }

    // ── Private helpers ──────────────────────────────────────────────────

    private static function resolveParameter(\ReflectionParameter $param, Input $input): mixed
    {
        /** @var mixed $default Psalm reports a mixed assignment without it; a parameter's default has any type (E-077). */
        $default  = self::valueWhenNotGiven($param);
        $typeName = self::typeOf($param);

        $argumentName = self::argumentNameOf($param);

        if ($argumentName !== null && $input->hasArgument($argumentName)) {
            return self::argumentValue(name: $argumentName, raw: $input->getArgument($argumentName), type: $typeName, default: $default);
        }

        $optionName = self::optionNameOf($param);

        if ($optionName !== null && $input->hasOption($optionName)) {
            return self::optionValue(name: $optionName, raw: $input->getOption($optionName), type: $typeName, default: $default);
        }

        return $default;
    }

    /** The default of the parameter, "no" for a flag, an empty list for an option that repeats; null otherwise. */
    private static function valueWhenNotGiven(\ReflectionParameter $param): mixed
    {
        $option = ($param->getAttributes(Option::class)[0] ?? null)?->newInstance();

        return match (true) {
            $param->isOptional()                                                           => $param->getDefaultValue(),
            $option === null || $param->allowsNull()                                       => null,
            !$option->acceptsValue && self::typeOf($param) === 'bool'                      => false,
            $option->isArray && $option->default === null && self::typeOf($param) === 'array' => [],
            default                                                                        => null,
        };
    }

    /** The type that read() gives the parameter; text for one that takes text, '' when it takes no value of the command line. */
    private static function typeOf(\ReflectionParameter $param): string
    {
        $type  = $param->getType();
        $names = match (true) {
            $type === null                         => ['mixed'],
            $type instanceof \ReflectionUnionType => array_map(strval(...), $type->getTypes()),
            default                                => [$type instanceof \ReflectionNamedType ? $type->getName() : ''],
        };
        $known = array_values(array_diff($names, ['null']));

        return match (true) {
            array_intersect(['string', 'mixed'], $known) !== []                        => 'string',
            \count($known) === 1                                                      => in_array($known[0], haystack: ['int', 'float', 'bool', 'array'], strict: true) ? $known[0] : '',
            array_diff($known, ['int', 'float']) === []                                => 'number',
            default                                                                    => '',
        };
    }

    /** @throws InvalidMapInputTargetException for a variadic parameter, and for one to fill that takes no value of the command line */
    private static function assertIsFillable(\ReflectionParameter $param, string $dtoClass): void
    {
        if ($param->isVariadic()) {
            throw InvalidMapInputTargetException::variadicParameter($dtoClass, $param->getName());
        }

        $marked = $param->getAttributes(Argument::class) !== [] || $param->getAttributes(Option::class) !== [];

        if (self::typeOf($param) === '' && ($marked || !$param->isOptional())) {
            throw InvalidMapInputTargetException::unsupportedType($dtoClass, $param->getName());
        }
    }

    /**
     * Reports why a parameter that needs a value has none.
     *
     * @throws InvalidOptionValueException|MissingArgumentException|InvalidMapInputTargetException
     */
    private static function refuseMissing(\ReflectionParameter $param, Input $input, string $dtoClass): never
    {
        $argument = self::argumentNameOf($param);
        $option   = self::optionNameOf($param);

        if ($option !== null && ($argument === null || $input->hasOption($option))) {
            throw InvalidOptionValueException::notGiven($option);
        }

        if ($argument !== null && ($option === null || $input->hasArgument($argument))) {
            throw MissingArgumentException::notGiven($argument);
        }

        throw InvalidMapInputTargetException::notInTheDefinition($dtoClass, $param->getName());
    }

    /** #[Argument] name, else the parameter name when it is not an option. */
    private static function argumentNameOf(\ReflectionParameter $param): ?string
    {
        $named = ($param->getAttributes(Argument::class)[0] ?? null)?->newInstance()->name;

        return $named ?? ($param->getAttributes(Option::class) === [] ? $param->getName() : null);
    }

    /** #[Option] name, else the parameter name when it is not an argument. */
    private static function optionNameOf(\ReflectionParameter $param): ?string
    {
        $named = ($param->getAttributes(Option::class)[0] ?? null)?->newInstance()->name;

        return $named ?? ($param->getAttributes(Argument::class) === [] ? $param->getName() : null);
    }

    /**
     * The value of an argument as its parameter's type.
     *
     * @throws InvalidArgumentValueException when the value cannot represent the type
     */
    private static function argumentValue(string $name, mixed $raw, string $type, mixed $default): mixed
    {
        if ($raw === null) {
            return $default;
        }

        return self::read(raw: $raw, type: $type) ?? throw match ($type) {
            'int'   => InvalidArgumentValueException::notAnInteger($name),
            'float', 'number' => InvalidArgumentValueException::notANumber($name),
            'bool'  => InvalidArgumentValueException::notYesOrNo($name),
            default => InvalidArgumentValueException::notASingleValue($name),
        };
    }

    /**
     * The value of an option as its parameter's type.
     *
     * @throws InvalidOptionValueException when the value cannot represent the type
     */
    private static function optionValue(string $name, mixed $raw, string $type, mixed $default): mixed
    {
        if ($raw === null) {
            return $default;
        }

        return self::read(raw: $raw, type: $type) ?? throw match ($type) {
            'int'   => InvalidOptionValueException::notAnInteger($name),
            'float', 'number' => InvalidOptionValueException::notANumber($name),
            'bool'  => InvalidOptionValueException::notYesOrNo($name),
            default => InvalidOptionValueException::notASingleValue($name),
        };
    }

    /**
     * A raw CLI value as the parameter's declared type, strictly, or null
     * when it cannot represent the type: "abc" and "1.5" are no integers,
     * "nope" is no boolean and an array no single value. Malformed input is
     * an error, never silently replaced by a default.
     */
    private static function read(mixed $raw, string $type): mixed
    {
        return match ($type) {
            'bool'  => is_bool($raw) ? $raw : self::truthOf($raw),
            'int'   => is_int($raw) ? $raw : filter_var($raw, filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE),
            'float' => is_float($raw) ? $raw : filter_var($raw, filter: FILTER_VALIDATE_FLOAT, options: FILTER_NULL_ON_FAILURE),
            'number' => self::read(raw: $raw, type: 'int') ?? self::read(raw: $raw, type: 'float'),
            'array' => is_array($raw) ? $raw : [$raw],
            default => is_scalar($raw) ? (string) $raw : null,
        };
    }

    /** The truth of a yes/no word, or null for any other value. */
    private static function truthOf(mixed $raw): ?bool
    {
        $word = is_scalar($raw) ? strtolower(trim((string) $raw)) : null;

        return match ($word) {
            '1', 'true', 'yes', 'y', 'on'      => true,
            '0', 'false', 'no', 'n', 'off', '' => false,
            default                            => null,
        };
    }

    /**
     * @param class-string $dtoClass
     */
    private static function assertIsMapInputTarget(string $dtoClass): void
    {
        if (!class_exists($dtoClass)) {
            throw InvalidMapInputTargetException::classMissing($dtoClass);
        }

        $attrs = (new \ReflectionClass($dtoClass))->getAttributes(MapInput::class);

        if ($attrs === []) {
            throw InvalidMapInputTargetException::notMarked($dtoClass);
        }
    }
}
