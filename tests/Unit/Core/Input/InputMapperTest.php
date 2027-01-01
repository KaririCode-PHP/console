<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Input;

use KaririCode\Console\Attribute\Argument;
use KaririCode\Console\Attribute\MapInput;
use KaririCode\Console\Attribute\Option;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Input\InputMapper;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\InvalidArgumentValueException;
use KaririCode\Console\Exception\InvalidMapInputTargetException;
use KaririCode\Console\Exception\InvalidOptionValueException;
use KaririCode\Console\Exception\MissingArgumentException;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InputMapper::class)]
#[CoversClass(Argument::class)]
#[CoversClass(Option::class)]
#[CoversClass(MapInput::class)]
final class InputMapperTest extends TestCase
{
    #[Test]
    public function mapsArgumentAndOptionsToReadonlyDto(): void
    {
        $dto = InputMapper::map(DeployInput::class, self::parsed(DeployInput::class, new ArrayInput(
            arguments: ['environment' => 'production'],
            options: ['force' => true, 'tag' => 'v2.3'],
        )));

        self::assertSame('production', $dto->environment);
        self::assertTrue($dto->force);
        self::assertSame('v2.3', $dto->tag);
    }

    #[Test]
    public function usesDefaultsWhenInputIsEmpty(): void
    {
        $dto = InputMapper::map(DeployInput::class, self::parsed(DeployInput::class, new ArrayInput()));

        self::assertSame('staging', $dto->environment);
        self::assertFalse($dto->force);
        self::assertSame('latest', $dto->tag);
    }

    #[Test]
    public function coercesIntegerParameter(): void
    {
        $dto = InputMapper::map(CountInput::class, self::parsed(CountInput::class, new ArgvInput(['42'])));

        self::assertSame(42, $dto->count);
    }

    /** @return iterable<string, array{string}> */
    public static function malformedIntegers(): iterable
    {
        yield 'letters'  => ['4x2'];
        yield 'fraction' => ['1.5'];
        yield 'empty'    => [''];
    }

    #[DataProvider('malformedIntegers')]
    #[Test]
    public function rejectsMalformedIntegerInsteadOfFallingBackToDefault(string $raw): void
    {
        $input = self::parsed(CountInput::class, new ArgvInput([$raw]));

        $this->expectException(ConsoleException::class);
        $this->expectExceptionCode(9003);

        InputMapper::map(CountInput::class, $input);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function booleanWords(): iterable
    {
        yield 'yes'   => ['yes', true];
        yield 'on'    => ['on', true];
        yield 'y'     => ['y', true];
        yield '1'     => ['1', true];
        yield 'no'    => ['no', false];
        yield 'off'   => ['off', false];
        yield 'false' => ['false', false];
    }

    #[DataProvider('booleanWords')]
    #[Test]
    public function coercesBooleanWordsFromOptionValues(string $word, bool $expected): void
    {
        $dto = InputMapper::map(ToggleInput::class, self::parsed(ToggleInput::class, new ArgvInput(["--dry-run={$word}"])));

        self::assertSame($expected, $dto->dryRun);
    }

    #[Test]
    public function rejectsUnrecognisedBooleanWord(): void
    {
        $input = self::parsed(ToggleInput::class, new ArgvInput(['--dry-run=nope']));

        $this->expectException(ConsoleException::class);
        $this->expectExceptionCode(9004);

        InputMapper::map(ToggleInput::class, $input);
    }

    #[Test]
    public function registerIntoForwardsArrayOptions(): void
    {
        $dto = InputMapper::map(TagsInput::class, self::parsed(TagsInput::class, new ArgvInput(['--tag', 'a', '--tag=b'])));

        self::assertSame(['a', 'b'], $dto->tag);
    }

    #[Test]
    public function coercesFloatStrictly(): void
    {
        $dto = InputMapper::map(RatioInput::class, self::parsed(RatioInput::class, new ArgvInput(['--ratio=0.25'])));
        self::assertSame(0.25, $dto->ratio);

        $this->expectExceptionCode(9004);
        InputMapper::map(RatioInput::class, self::parsed(RatioInput::class, new ArgvInput(['--ratio=quarter'])));
    }

    /** Input a program builds has typed values already; a command line only has words. */
    #[Test]
    public function keepsValuesThatAlreadyHaveTheTypeOfTheParameter(): void
    {
        $dto = InputMapper::map(ParcelInput::class, self::parsed(ParcelInput::class, new ArrayInput(
            arguments: ['weight' => 2.5, 'fragile' => true, 'label' => 'blue'],
            options: ['count' => 3, 'stops' => ['Rio', 'Recife'], 'shelf' => 7],
        )));

        self::assertSame([2.5, true, 'blue'], [$dto->weight, $dto->fragile, $dto->label]);
        self::assertSame([3, ['Rio', 'Recife']], [$dto->count, $dto->stops]);
        self::assertSame('7', $dto->shelf, 'a union type takes the text');
        self::assertSame([null, null], [$dto->region, $dto->carrier]);
    }

    #[Test]
    public function oneValueForAnArrayParameterIsAListOfOne(): void
    {
        $dto = InputMapper::map(ParcelInput::class, self::parsed(ParcelInput::class, new ArrayInput(options: ['stops' => 'Rio'])));

        self::assertSame(['Rio'], $dto->stops);
    }

    #[Test]
    public function aParameterWithoutAnAttributeIsNotOnTheCommandLine(): void
    {
        $definition = new ConcreteInputDefinition();
        InputMapper::registerInto(ParcelInput::class, $definition);

        self::assertFalse($definition->hasArgument('source'));
        self::assertFalse($definition->hasOption('source'));
        self::assertSame('counter', InputMapper::map(ParcelInput::class, self::parsed(ParcelInput::class, new ArrayInput()))->source);
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>, \Exception}> */
    public static function valuesOfAnotherType(): iterable
    {
        yield 'an argument that is no number'     => [['weight' => 'heavy'], [], InvalidArgumentValueException::notANumber('weight')];
        yield 'an argument that is no yes or no'  => [['fragile' => 'perhaps'], [], InvalidArgumentValueException::notYesOrNo('fragile')];
        yield 'a list for a yes or no'            => [['fragile' => ['yes']], [], InvalidArgumentValueException::notYesOrNo('fragile')];
        yield 'a list for the text of an argument' => [['label' => ['a', 'b']], [], InvalidArgumentValueException::notASingleValue('label')];
        yield 'an option that is no integer'      => [[], ['count' => 'many'], InvalidOptionValueException::notAnInteger('count')];
        yield 'a list for the text of an option'  => [[], ['note' => ['a', 'b']], InvalidOptionValueException::notASingleValue('note')];
    }

    /**
     * @param array<string, mixed> $arguments
     * @param array<string, mixed> $options
     */
    #[DataProvider('valuesOfAnotherType')]
    #[Test]
    public function refusesAValueThatDoesNotFitTheParameter(array $arguments, array $options, \Exception $failure): void
    {
        $input = self::parsed(ParcelInput::class, new ArrayInput($arguments, $options));

        $this->expectExceptionObject($failure);

        InputMapper::map(ParcelInput::class, $input);
    }

    /** @return iterable<string, array{class-string, \Exception}> */
    public static function classesThatCannotBeFilled(): iterable
    {
        yield 'an option of an enum' => [EnumOptionInput::class, InvalidMapInputTargetException::unsupportedType(EnumOptionInput::class, 'format')];
        yield 'an argument of two types that text does not fit' => [MixedListInput::class, InvalidMapInputTargetException::unsupportedType(MixedListInput::class, 'size')];
        yield 'a service without a default' => [ServiceInput::class, InvalidMapInputTargetException::unsupportedType(ServiceInput::class, 'clock')];
        yield 'a variadic parameter' => [VariadicInput::class, InvalidMapInputTargetException::variadicParameter(VariadicInput::class, 'files')];
    }

    /**
     * PHP would end the command with a TypeError once it runs; this is a fault of the class, so it is told at once.
     *
     * @param class-string $dto
     */
    #[Group('fail-closed')]
    #[DataProvider('classesThatCannotBeFilled')]
    #[Test]
    public function aClassThatCannotBeFilledIsRefusedBeforeTheCommandRuns(string $dto, \Exception $failure): void
    {
        $refused = [];

        foreach ([static fn() => InputMapper::registerInto($dto, new ConcreteInputDefinition()), static fn() => InputMapper::map($dto, new ArrayInput())] as $use) {
            try {
                $use();
            } catch (InvalidMapInputTargetException $thrown) {
                $refused[] = [$thrown->getMessage(), $thrown->className, $thrown->parameter];
            }
        }

        \assert($failure instanceof InvalidMapInputTargetException);
        $expected = [$failure->getMessage(), $failure->className, $failure->parameter];
        self::assertSame([$expected, $expected], $refused);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> the options, and the one that misses */
    public static function requiredOptions(): iterable
    {
        yield 'text' => [['count' => '2', 'ratio' => '0.5'], 'region'];
        yield 'a number' => [['region' => 'eu', 'ratio' => '0.5'], 'count'];
        yield 'one of two number types' => [['region' => 'eu', 'count' => '2'], 'ratio'];
    }

    /** @param array<string, mixed> $options */
    #[Group('fail-closed')]
    #[DataProvider('requiredOptions')]
    #[Test]
    public function anOptionWithoutDefaultThatIsNotGivenIsAUsageError(array $options, string $missing): void
    {
        $this->expectExceptionObject(InvalidOptionValueException::notGiven($missing));

        InputMapper::map(RequiredInput::class, self::parsed(RequiredInput::class, new ArrayInput([], $options)));
    }

    /** A flag that is not given says no, and an option that repeats was given no time: neither needs a default. */
    #[Test]
    public function aFlagAndAListNeedNoDefault(): void
    {
        $dto = InputMapper::map(RequiredInput::class, self::parsed(RequiredInput::class, new ArrayInput([], ['region' => 'eu', 'count' => '2', 'ratio' => '0.5'])));

        self::assertSame([false, [], null, 0.5], [$dto->force, $dto->tag, $dto->note, $dto->ratio]);
        self::assertSame(3, InputMapper::map(RequiredInput::class, self::parsed(RequiredInput::class, new ArrayInput([], ['region' => 'eu', 'count' => '2', 'ratio' => '3'])))->ratio);
    }

    #[Group('fail-closed')]
    #[Test]
    public function anArgumentOrAParameterThatTheInputDoesNotDefineIsRefused(): void
    {
        $failures = [];

        foreach ([PathInput::class, LooseInput::class] as $dto) {
            try {
                InputMapper::map($dto, new ArrayInput());
            } catch (ConsoleException $thrown) {
                $failures[] = $thrown->getMessage();
            }
        }

        self::assertSame([
            MissingArgumentException::notGiven('path')->getMessage(),
            InvalidMapInputTargetException::notInTheDefinition(LooseInput::class, 'token')->getMessage(),
        ], $failures);
    }

    /** A parameter without an attribute reads what the command defines by hand under its name. */
    #[Test]
    public function aParameterWithoutAnAttributeReportsTheArgumentOrTheOptionOfItsName(): void
    {
        $failures = [];

        foreach ([true, false] as $asArgument) {
            $definition = new ConcreteInputDefinition();
            $asArgument ? $definition->addArgument(new ArgumentDescriptor('token', 'Token', required: false)) : $definition->addOption(new OptionDescriptor('token', 'Token'));
            $input = new ArrayInput();
            $input->parse($definition);

            try {
                InputMapper::map(LooseInput::class, $input);
            } catch (ConsoleException $thrown) {
                $failures[] = $thrown->getMessage();
            }
        }

        self::assertSame([MissingArgumentException::notGiven('token')->getMessage(), InvalidOptionValueException::notGiven('token')->getMessage()], $failures);
    }

    #[Test]
    public function aClassWithoutAConstructorHasNothingToFill(): void
    {
        $definition = new ConcreteInputDefinition();
        InputMapper::registerInto(EmptyInput::class, $definition);

        self::assertSame([], $definition->arguments);
        self::assertSame([], $definition->options);

        $this->expectExceptionObject(InvalidMapInputTargetException::noConstructor(EmptyInput::class));

        InputMapper::map(EmptyInput::class, new ArrayInput());
    }

    #[Test]
    public function refusesAClassThatDoesNotExist(): void
    {
        $this->expectExceptionObject(InvalidMapInputTargetException::classMissing('Acme\Missing'));

        InputMapper::map('Acme\Missing', new ArrayInput()); // @phpstan-ignore argument.type (deliberately invalid)
    }

    #[Test]
    public function throwsForClassWithoutMapInputAttribute(): void
    {
        $this->expectException(ConsoleException::class);

        InputMapper::map(NoAttributeDto::class, new ArrayInput());
    }

    #[Test]
    public function resultIsActuallyReadonly(): void
    {
        $dto = InputMapper::map(DeployInput::class, self::parsed(DeployInput::class, new ArrayInput()));

        self::assertTrue((new \ReflectionClass($dto))->isReadOnly());
    }

    /**
     * The production flow: configure() calls registerInto(), Application
     * parses, execute() maps.
     *
     * @param class-string $dto
     */
    private static function parsed(string $dto, Input $input): Input
    {
        $definition = new ConcreteInputDefinition();
        InputMapper::registerInto($dto, $definition);
        $input->parse($definition);

        return $input;
    }
}

#[MapInput]
final readonly class DeployInput
{
    public function __construct(
        #[Argument]
        public string $environment = 'staging',
        #[Option(acceptsValue: false)]
        public bool $force = false,
        #[Option]
        public string $tag = 'latest',
    ) {}
}

#[MapInput]
final readonly class CountInput
{
    public function __construct(
        #[Argument]
        public int $count = 0,
    ) {}
}

#[MapInput]
final readonly class ToggleInput
{
    public function __construct(
        #[Option(name: 'dry-run')]
        public bool $dryRun = false,
    ) {}
}

#[MapInput]
final readonly class TagsInput
{
    /** @param list<string> $tag */
    public function __construct(
        #[Option(isArray: true)]
        public array $tag = [],
    ) {}
}

#[MapInput]
final readonly class RatioInput
{
    public function __construct(
        #[Option]
        public float $ratio = 1.0,
    ) {}
}

#[MapInput]
final readonly class ParcelInput
{
    /** @param list<string> $stops */
    public function __construct(
        #[Argument]
        public float $weight = 1.0,
        #[Argument]
        public bool $fragile = false,
        #[Argument]
        public string $label = 'none',
        #[Argument]
        public ?string $region = null,
        #[Option]
        public int $count = 1,
        #[Option]
        public string $note = 'none',
        #[Option]
        public ?string $carrier = null,
        #[Option]
        public array $stops = [],
        #[Option]
        public int|string $shelf = 'A',
        public string $source = 'counter',
    ) {}
}

#[MapInput]
final class EmptyInput {}

final class NoAttributeDto
{
    public string $name = '';
}

enum Format
{
    case Table;
}

#[MapInput]
final readonly class EnumOptionInput
{
    public function __construct(
        #[Option]
        public Format $format = Format::Table,
    ) {}
}

#[MapInput]
final readonly class MixedListInput
{
    public function __construct(
        #[Argument]
        public int|bool $size,
    ) {}
}

#[MapInput]
final readonly class ServiceInput
{
    public function __construct(
        public \DateTimeImmutable $clock,
        public Format $format = Format::Table,
    ) {}
}

#[MapInput]
final readonly class VariadicInput
{
    /** @var array<array-key, string> */
    public array $files;

    public function __construct(
        #[Argument]
        string ...$files,
    ) {
        $this->files = $files;
    }
}

#[MapInput]
final readonly class RequiredInput
{
    /** @param list<string> $tag */
    public function __construct(
        #[Option]
        public string $region,
        #[Option]
        public int $count,
        #[Option]
        public int|float $ratio,
        #[Option(acceptsValue: false)]
        public bool $force,
        #[Option(isArray: true)]
        public array $tag,
        #[Option]
        public ?string $note,
        public Format $format = Format::Table,
    ) {}
}

#[MapInput]
final readonly class PathInput
{
    public function __construct(
        #[Argument]
        public string $path,
    ) {}
}

#[MapInput]
final readonly class LooseInput
{
    public function __construct(public string $token) {}
}
