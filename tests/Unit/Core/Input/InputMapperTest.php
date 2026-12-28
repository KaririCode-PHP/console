<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Input;

use KaririCode\Console\Attribute\Argument;
use KaririCode\Console\Attribute\MapInput;
use KaririCode\Console\Attribute\Option;
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\InvalidArgumentValueException;
use KaririCode\Console\Exception\InvalidMapInputTargetException;
use KaririCode\Console\Exception\InvalidOptionValueException;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Input\InputMapper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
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
