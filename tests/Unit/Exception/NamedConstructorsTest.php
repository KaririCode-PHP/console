<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Exception;

use KaririCode\Console\Exception\CommandExecutionException;
use KaririCode\Console\Exception\CommandLoaderException;
use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Exception\ConsoleCode;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Exception\HiddenInputUnavailableException;
use KaririCode\Console\Exception\InvalidAnswerException;
use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
use KaririCode\Console\Exception\InvalidArgumentValueException;
use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Exception\InvalidMapInputTargetException;
use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidOptionValueException;
use KaririCode\Console\Exception\InvalidProgressBarException;
use KaririCode\Console\Exception\InvalidPromptException;
use KaririCode\Console\Exception\InvalidSettingException;
use KaririCode\Console\Exception\InvalidSourceLocationException;
use KaririCode\Console\Exception\InvalidStreamException;
use KaririCode\Console\Exception\InvalidTraceException;
use KaririCode\Console\Exception\MissingArgumentException;
use KaririCode\Console\Exception\OutputWriteException;
use KaririCode\Console\Exception\UndefinedInputException;
use KaririCode\Console\Exception\UnexpectedOperandException;
use KaririCode\Console\Exception\UnknownArgumentException;
use KaririCode\Console\Exception\UnknownOptionException;
use KaririCode\Console\Exception\UnsupportedRequestException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Every named constructor of every failure (ADR-019): the code it carries,
 * the message it writes, the data it keeps and the exception it keeps
 * behind it. The arguments are distinct, so a datum written to the wrong
 * property, or not written, fails its case; the messages are the fixed
 * texts of the rules, with the names the definition holds.
 */
#[CoversClass(CommandExecutionException::class)]
#[CoversClass(CommandLoaderException::class)]
#[CoversClass(CommandNotFoundException::class)]
#[CoversClass(HiddenInputUnavailableException::class)]
#[CoversClass(InvalidAnswerException::class)]
#[CoversClass(InvalidArgumentDefinitionException::class)]
#[CoversClass(InvalidArgumentValueException::class)]
#[CoversClass(InvalidCommandException::class)]
#[CoversClass(InvalidMapInputTargetException::class)]
#[CoversClass(InvalidOptionDefinitionException::class)]
#[CoversClass(InvalidOptionValueException::class)]
#[CoversClass(InvalidProgressBarException::class)]
#[CoversClass(InvalidPromptException::class)]
#[CoversClass(InvalidSettingException::class)]
#[CoversClass(InvalidSourceLocationException::class)]
#[CoversClass(InvalidStreamException::class)]
#[CoversClass(InvalidTraceException::class)]
#[CoversClass(MissingArgumentException::class)]
#[CoversClass(OutputWriteException::class)]
#[CoversClass(UndefinedInputException::class)]
#[CoversClass(UnexpectedOperandException::class)]
#[CoversClass(UnknownArgumentException::class)]
#[CoversClass(UnknownOptionException::class)]
#[CoversClass(UnsupportedRequestException::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return array<string, array{\Closure(): ConsoleException, ConsoleCode, string, array<string, mixed>, bool}> */
    public static function namedConstructors(): array
    {
        return [
            'CommandNotFoundException::notRegistered' => [
                static fn(): ConsoleException => CommandNotFoundException::notRegistered(commandName: 'deploy'),
                ConsoleCode::CommandNotFound,
                '[CN_9001] No command is registered under that name; run "list" to see the commands.',
                ['commandName' => 'deploy'],
                false,
            ],
            'CommandExecutionException::threw' => [
                static fn(): ConsoleException => CommandExecutionException::threw(commandName: 'deploy', previous: new \RuntimeException('boom')),
                ConsoleCode::CommandFailed,
                '[CN_9002] The command "deploy" ended on an exception it did not catch.',
                ['commandName' => 'deploy'],
                true,
            ],
            'InvalidArgumentValueException::notAnInteger' => [
                static fn(): ConsoleException => InvalidArgumentValueException::notAnInteger(argumentName: 'path'),
                ConsoleCode::InvalidArgumentValue,
                '[CN_9003] The argument "path" expects an integer.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentValueException::notANumber' => [
                static fn(): ConsoleException => InvalidArgumentValueException::notANumber(argumentName: 'path'),
                ConsoleCode::InvalidArgumentValue,
                '[CN_9003] The argument "path" expects a number.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentValueException::notYesOrNo' => [
                static fn(): ConsoleException => InvalidArgumentValueException::notYesOrNo(argumentName: 'path'),
                ConsoleCode::InvalidArgumentValue,
                '[CN_9003] The argument "path" expects yes/no, true/false, on/off or 1/0.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentValueException::notASingleValue' => [
                static fn(): ConsoleException => InvalidArgumentValueException::notASingleValue(argumentName: 'path'),
                ConsoleCode::InvalidArgumentValue,
                '[CN_9003] The argument "path" expects a single value.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentValueException::notOneOf' => [
                static fn(): ConsoleException => InvalidArgumentValueException::notOneOf(argumentName: 'shell', choices: 'bash, fish'),
                ConsoleCode::InvalidArgumentValue,
                '[CN_9003] The argument "shell" expects one of: bash, fish.',
                ['argumentName' => 'shell'],
                false,
            ],
            'InvalidOptionValueException::takesNoValue' => [
                static fn(): ConsoleException => InvalidOptionValueException::takesNoValue(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" takes no value.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::valueMissing' => [
                static fn(): ConsoleException => InvalidOptionValueException::valueMissing(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" expects a value.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::notAnInteger' => [
                static fn(): ConsoleException => InvalidOptionValueException::notAnInteger(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" expects an integer.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::notANumber' => [
                static fn(): ConsoleException => InvalidOptionValueException::notANumber(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" expects a number.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::notYesOrNo' => [
                static fn(): ConsoleException => InvalidOptionValueException::notYesOrNo(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" expects yes/no, true/false, on/off or 1/0.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::notASingleValue' => [
                static fn(): ConsoleException => InvalidOptionValueException::notASingleValue(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--env" expects a single value.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionValueException::notOneOf' => [
                static fn(): ConsoleException => InvalidOptionValueException::notOneOf(optionName: 'format', choices: 'table, json'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--format" expects one of: table, json.',
                ['optionName' => 'format'],
                false,
            ],
            'InvalidOptionValueException::notAProgramName' => [
                static fn(): ConsoleException => InvalidOptionValueException::notAProgramName(optionName: 'program'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The option "--program" expects a program name of letters, digits, "_", "." and "-".',
                ['optionName' => 'program'],
                false,
            ],
            'InvalidOptionValueException::notGiven' => [
                static fn(): ConsoleException => InvalidOptionValueException::notGiven(optionName: 'env'),
                ConsoleCode::InvalidOptionValue,
                '[CN_9004] The required option "--env" was not given.',
                ['optionName' => 'env'],
                false,
            ],
            'MissingArgumentException::notGiven' => [
                static fn(): ConsoleException => MissingArgumentException::notGiven(argumentName: 'path'),
                ConsoleCode::MissingArgument,
                '[CN_9005] The required argument "path" was not given.',
                ['argumentName' => 'path'],
                false,
            ],
            'UnexpectedOperandException::beyondTheArguments' => [
                static fn(): ConsoleException => UnexpectedOperandException::beyondTheArguments(operand: 'extra', accepted: 2),
                ConsoleCode::UnexpectedOperand,
                '[CN_9009] The command line holds more operands than the 2 argument(s) the command accepts.',
                ['operand' => 'extra', 'accepted' => 2],
                false,
            ],
            'UnknownArgumentException::notDefined' => [
                static fn(): ConsoleException => UnknownArgumentException::notDefined(argumentName: 'path'),
                ConsoleCode::UnknownArgument,
                '[CN_9010] The input names an argument the command does not define.',
                ['argumentName' => 'path'],
                false,
            ],
            'UnknownOptionException::notDefined' => [
                static fn(): ConsoleException => UnknownOptionException::notDefined(optionName: 'env'),
                ConsoleCode::UnknownOption,
                '[CN_9011] The command defines no option of that name.',
                ['option' => '--env'],
                false,
            ],
            'UnknownOptionException::notAShortcut' => [
                static fn(): ConsoleException => UnknownOptionException::notAShortcut(shortcut: 'e'),
                ConsoleCode::UnknownOption,
                '[CN_9011] The command defines no option with that shortcut.',
                ['option' => '-e'],
                false,
            ],
            'InvalidAnswerException::notYesOrNo' => [
                static fn(): ConsoleException => InvalidAnswerException::notYesOrNo(),
                ConsoleCode::InvalidAnswer,
                '[CN_9012] The answer expects yes/no, y/n, true/false, on/off or 1/0.',
                [],
                false,
            ],
            'InvalidAnswerException::notAnInteger' => [
                static fn(): ConsoleException => InvalidAnswerException::notAnInteger(),
                ConsoleCode::InvalidAnswer,
                '[CN_9012] The answer expects an integer.',
                [],
                false,
            ],
            'InvalidAnswerException::noValidChoice' => [
                static fn(): ConsoleException => InvalidAnswerException::noValidChoice(attempts: 3),
                ConsoleCode::InvalidAnswer,
                '[CN_9012] No valid answer came in 3 attempts.',
                ['attempts' => 3],
                false,
            ],
            'OutputWriteException::cannotOpen' => [
                static fn(): ConsoleException => OutputWriteException::cannotOpen(stream: 'php://stdout'),
                ConsoleCode::OutputWriteFailed,
                '[CN_9007] The stream "php://stdout" cannot be opened for writing.',
                ['stream' => 'php://stdout'],
                false,
            ],
            'OutputWriteException::writeFailed' => [
                static fn(): ConsoleException => OutputWriteException::writeFailed(),
                ConsoleCode::OutputWriteFailed,
                '[CN_9007] Writing to the output stream failed.',
                [],
                false,
            ],
            'CommandLoaderException::directoryMissing' => [
                static fn(): ConsoleException => CommandLoaderException::directoryMissing(path: '/srv/app/commands'),
                ConsoleCode::CommandLoaderFailed,
                '[CN_9006] A directory the command loader scans does not exist.',
                ['path' => '/srv/app/commands'],
                false,
            ],
            'UnsupportedRequestException::notACommandContext' => [
                static fn(): ConsoleException => UnsupportedRequestException::notACommandContext(type: 'stdClass'),
                ConsoleCode::UnsupportedRequest,
                '[CN_9008] ConsoleNormalizer normalizes a CommandContext only; ask canNormalize() first.',
                ['type' => 'stdClass'],
                false,
            ],
            'InvalidArgumentDefinitionException::malformedName' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::malformedName(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] An argument name starts with a letter or a digit and holds only letters, digits, "_", ":", "." and "-".',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentDefinitionException::requiredWithDefault' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::requiredWithDefault(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] The argument "path" is required, so it takes no default.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentDefinitionException::defaultNotAList' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::defaultNotAList(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] The array argument "path" takes an array as its default.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentDefinitionException::alreadyDefined' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::alreadyDefined(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] The command already defines the argument "path".',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentDefinitionException::afterArrayArgument' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::afterArrayArgument(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] The argument "path" follows an array argument, which takes every remaining operand.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidArgumentDefinitionException::requiredAfterOptional' => [
                static fn(): ConsoleException => InvalidArgumentDefinitionException::requiredAfterOptional(argumentName: 'path'),
                ConsoleCode::InvalidArgumentDefinition,
                '[CN_9020] The required argument "path" follows an optional one.',
                ['argumentName' => 'path'],
                false,
            ],
            'InvalidOptionDefinitionException::malformedName' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::malformedName(optionName: 'env'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] An option name starts with a letter or a digit and holds only letters, digits, "_", ":", "." and "-".',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionDefinitionException::malformedShortcut' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::malformedShortcut(optionName: 'env', shortcut: 'e'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The shortcut of the option "--env" is one letter or digit.',
                ['optionName' => 'env', 'shortcut' => 'e'],
                false,
            ],
            'InvalidOptionDefinitionException::flagWithDefault' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::flagWithDefault(optionName: 'env'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The flag "--env" is never an array, and its default is null or false.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionDefinitionException::defaultNotAList' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::defaultNotAList(optionName: 'env'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The array option "--env" takes an array as its default.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionDefinitionException::alreadyDefined' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::alreadyDefined(optionName: 'env'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The command already defines the option "--env".',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidOptionDefinitionException::shortcutTaken' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::shortcutTaken(optionName: 'env', shortcut: 'e', takenBy: 'environment'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The shortcut "-e" of the option "--env" already belongs to "--environment".',
                ['optionName' => 'env', 'shortcut' => 'e', 'takenBy' => 'environment'],
                false,
            ],
            'InvalidOptionDefinitionException::globalOptionClaimed' => [
                static fn(): ConsoleException => InvalidOptionDefinitionException::globalOptionClaimed(optionName: 'env'),
                ConsoleCode::InvalidOptionDefinition,
                '[CN_9021] The option "--env" claims the name or the shortcut of a global option: --help, --quiet, --verbose, --version, --no-interaction, -h, -q, -v, -V or -n.',
                ['optionName' => 'env'],
                false,
            ],
            'InvalidCommandException::malformedName' => [
                static fn(): ConsoleException => InvalidCommandException::malformedName(commandName: 'deploy'),
                ConsoleCode::InvalidCommand,
                '[CN_9022] A command name or alias starts with a letter or a digit and holds only letters, digits, ":", ".", "_" and "-".',
                ['commandName' => 'deploy'],
                false,
            ],
            'InvalidCommandException::aliasTaken' => [
                static fn(): ConsoleException => InvalidCommandException::aliasTaken(alias: 'ship', commandName: 'deploy', owner: 'release'),
                ConsoleCode::InvalidCommand,
                '[CN_9022] The alias "ship" of the command "deploy" already belongs to "release".',
                ['alias' => 'ship', 'commandName' => 'deploy', 'owner' => 'release'],
                false,
            ],
            'InvalidCommandException::classMissing' => [
                static fn(): ConsoleException => InvalidCommandException::classMissing(commandName: 'deploy', className: 'App\\Missing'),
                ConsoleCode::InvalidCommand,
                '[CN_9022] The class registered for the command "deploy" does not exist.',
                ['commandName' => 'deploy', 'className' => 'App\\Missing'],
                false,
            ],
            'InvalidCommandException::notACommand' => [
                static fn(): ConsoleException => InvalidCommandException::notACommand(commandName: 'deploy', className: 'App\\Missing'),
                ConsoleCode::InvalidCommand,
                '[CN_9022] The class registered for the command "deploy" does not implement Command.',
                ['commandName' => 'deploy', 'className' => 'App\\Missing'],
                false,
            ],
            'UndefinedInputException::argumentNotDefined' => [
                static fn(): ConsoleException => UndefinedInputException::argumentNotDefined(name: 'region'),
                ConsoleCode::UndefinedInput,
                '[CN_9023] The definition holds no argument of that name; ask hasArgument() first.',
                ['name' => 'region'],
                false,
            ],
            'UndefinedInputException::optionNotDefined' => [
                static fn(): ConsoleException => UndefinedInputException::optionNotDefined(name: 'region'),
                ConsoleCode::UndefinedInput,
                '[CN_9023] The definition holds no option of that name; ask hasOption() first.',
                ['name' => 'region'],
                false,
            ],
            'InvalidMapInputTargetException::classMissing' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::classMissing(className: 'App\\Missing'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] InputMapper was asked to fill a class that does not exist.',
                ['className' => 'App\\Missing'],
                false,
            ],
            'InvalidMapInputTargetException::notMarked' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::notMarked(className: 'App\\Missing'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] InputMapper fills only a class marked #[MapInput].',
                ['className' => 'App\\Missing'],
                false,
            ],
            'InvalidMapInputTargetException::noConstructor' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::noConstructor(className: 'App\\Missing'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] InputMapper fills a class through its constructor, and the class declares none.',
                ['className' => 'App\\Missing'],
                false,
            ],
            'InvalidMapInputTargetException::variadicParameter' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::variadicParameter(className: 'App\\Missing', parameter: 'format'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] InputMapper does not fill a variadic parameter; declare an array with isArray: true.',
                ['className' => 'App\\Missing', 'parameter' => 'format'],
                false,
            ],
            'InvalidMapInputTargetException::unsupportedType' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::unsupportedType(className: 'App\\Missing', parameter: 'format'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] InputMapper fills parameters that take a string, an int, a float, a bool or an array.',
                ['className' => 'App\\Missing', 'parameter' => 'format'],
                false,
            ],
            'InvalidMapInputTargetException::notInTheDefinition' => [
                static fn(): ConsoleException => InvalidMapInputTargetException::notInTheDefinition(className: 'App\\Missing', parameter: 'format'),
                ConsoleCode::InvalidMapInputTarget,
                '[CN_9024] The input defines no argument and no option for a required parameter of the class.',
                ['className' => 'App\\Missing', 'parameter' => 'format'],
                false,
            ],
            'InvalidPromptException::noChoices' => [
                static fn(): ConsoleException => InvalidPromptException::noChoices(),
                ConsoleCode::InvalidPrompt,
                '[CN_9025] A selection needs at least one choice.',
                [],
                false,
            ],
            'InvalidPromptException::defaultOutsideChoices' => [
                static fn(): ConsoleException => InvalidPromptException::defaultOutsideChoices(defaultIndex: 5, choiceCount: 4),
                ConsoleCode::InvalidPrompt,
                '[CN_9025] A default index lies outside the choices.',
                ['defaultIndex' => 5, 'choiceCount' => 4],
                false,
            ],
            'InvalidStreamException::notAnOpenStream' => [
                static fn(): ConsoleException => InvalidStreamException::notAnOpenStream(),
                ConsoleCode::InvalidStream,
                '[CN_9026] The value is not an open stream resource.',
                [],
                false,
            ],
            'HiddenInputUnavailableException::noStty' => [
                static fn(): ConsoleException => HiddenInputUnavailableException::noStty(),
                ConsoleCode::HiddenInputUnavailable,
                '[CN_9027] The terminal cannot hide what is typed, since stty is unavailable; the secret is not read.',
                [],
                false,
            ],
            'InvalidTraceException::malformedTraceId' => [
                static fn(): ConsoleException => InvalidTraceException::malformedTraceId(),
                ConsoleCode::InvalidTrace,
                '[CN_9028] A trace id is 32 lowercase hex characters, not all zeros.',
                [],
                false,
            ],
            'InvalidTraceException::malformedSpanId' => [
                static fn(): ConsoleException => InvalidTraceException::malformedSpanId(),
                ConsoleCode::InvalidTrace,
                '[CN_9028] A span id is 16 lowercase hex characters, not all zeros.',
                [],
                false,
            ],
            'InvalidTraceException::spanEndsBeforeStart' => [
                static fn(): ConsoleException => InvalidTraceException::spanEndsBeforeStart(),
                ConsoleCode::InvalidTrace,
                '[CN_9028] A span cannot end before it starts.',
                [],
                false,
            ],
            'InvalidSourceLocationException::lineBelowOne' => [
                static fn(): ConsoleException => InvalidSourceLocationException::lineBelowOne(),
                ConsoleCode::InvalidSourceLocation,
                '[CN_9029] A line number starts at 1.',
                [],
                false,
            ],
            'InvalidSourceLocationException::columnWithoutLine' => [
                static fn(): ConsoleException => InvalidSourceLocationException::columnWithoutLine(),
                ConsoleCode::InvalidSourceLocation,
                '[CN_9029] A column needs a line.',
                [],
                false,
            ],
            'InvalidSourceLocationException::columnBelowOne' => [
                static fn(): ConsoleException => InvalidSourceLocationException::columnBelowOne(),
                ConsoleCode::InvalidSourceLocation,
                '[CN_9029] A column number starts at 1.',
                [],
                false,
            ],
            'InvalidProgressBarException::negativeTotal' => [
                static fn(): ConsoleException => InvalidProgressBarException::negativeTotal(),
                ConsoleCode::InvalidProgressBar,
                '[CN_9030] The total of a progress bar is 0, for an unknown total, or more.',
                [],
                false,
            ],
            'InvalidProgressBarException::widthBelowOne' => [
                static fn(): ConsoleException => InvalidProgressBarException::widthBelowOne(),
                ConsoleCode::InvalidProgressBar,
                '[CN_9030] A progress bar is at least one column wide.',
                [],
                false,
            ],
            'InvalidSettingException::notAString' => [
                static fn(): ConsoleException => InvalidSettingException::notAString(setting: 'console.name'),
                ConsoleCode::InvalidSetting,
                '[CN_9031] The setting console.name must be a string.',
                ['setting' => 'console.name'],
                false,
            ],
            'InvalidSettingException::notABoolean' => [
                static fn(): ConsoleException => InvalidSettingException::notABoolean(setting: 'console.debug'),
                ConsoleCode::InvalidSetting,
                '[CN_9031] The setting console.debug must be a boolean.',
                ['setting' => 'console.debug'],
                false,
            ],
            'InvalidSettingException::notAListOfPaths' => [
                static fn(): ConsoleException => InvalidSettingException::notAListOfPaths(setting: 'console.scan_paths'),
                ConsoleCode::InvalidSetting,
                '[CN_9031] The setting console.scan_paths must be an array of strings.',
                ['setting' => 'console.scan_paths'],
                false,
            ],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('namedConstructors')]
    #[Test]
    public function aNamedConstructorWritesItsRuleAndKeepsItsData(\Closure $build, ConsoleCode $code, string $message, array $data, bool $keepsTheException): void
    {
        $failure = $build();

        self::assertInstanceOf(ConsoleException::class, $failure);
        self::assertSame($code, $failure->errorCode);
        self::assertSame($code->value, $failure->getCode());
        self::assertSame($message, $failure->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, $failure->{$property}, $property);
        }

        self::assertSame($keepsTheException ? 'boom' : null, $failure->getPrevious()?->getMessage());
    }

    #[Test]
    public function everyNamedConstructorHasACase(): void
    {
        $named = [];

        foreach (glob(__DIR__ . '/../../../src/Exception/*Exception.php') ?: [] as $file) {
            $name = 'KaririCode\\Console\\Exception\\' . basename($file, '.php');

            if (!class_exists($name) && !interface_exists($name)) {
                self::fail($name . ' is not a type');
            }

            $class = new ReflectionClass($name);

            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_STATIC) as $method) {
                if ($method->getDeclaringClass()->getName() === $class->getName()) {
                    $named[] = $class->getShortName() . '::' . $method->getName();
                }
            }
        }

        sort($named);
        $cases = array_keys(self::namedConstructors());
        sort($cases);

        self::assertSame($named, $cases);
    }
}
