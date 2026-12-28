<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\ValueObject;

use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\CommandDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Definitions fail at configure() time, not later as confusing parse errors.
 */
#[CoversClass(OptionDescriptor::class)]
#[CoversClass(ArgumentDescriptor::class)]
#[CoversClass(ConcreteInputDefinition::class)]
#[CoversClass(CommandDescriptor::class)]
final class DescriptorValidationTest extends TestCase
{
    /**
     * A definition the command got wrong is Configuration (E-076): a change
     * of the command's code fixes it, not of what the operator typed.
     *
     * @return iterable<string, array{\Closure(): mixed, class-string<ConsoleException>, string}>
     */
    public static function invalidDeclarations(): iterable
    {
        $option   = InvalidOptionDefinitionException::class;
        $argument = InvalidArgumentDefinitionException::class;

        yield 'option name with space'      => [static fn() => new OptionDescriptor('dry run', ''), $option, 'An option name starts with a letter or a digit'];
        yield 'option name with dashes'     => [static fn() => new OptionDescriptor('--force', ''), $option, 'An option name starts with a letter or a digit'];
        yield 'option name with line feed'  => [static fn() => new OptionDescriptor("force\n", ''), $option, 'An option name starts with a letter or a digit'];
        yield 'shortcut with line feed'     => [static fn() => new OptionDescriptor('force', '', shortcut: "f\n"), $option, 'The shortcut of the option "--force" is one letter or digit.'];
        yield 'two-letter shortcut'         => [static fn() => new OptionDescriptor('force', '', shortcut: 'fo'), $option, 'The shortcut of the option "--force" is one letter or digit.'];
        yield 'array flag'                  => [static fn() => new OptionDescriptor('v', '', acceptsValue: false, isArray: true), $option, 'The flag "--v" is never an array'];
        yield 'flag with truthy default'    => [static fn() => new OptionDescriptor('f', '', default: true, acceptsValue: false), $option, 'The flag "--f" is never an array'];
        yield 'array option scalar default' => [static fn() => new OptionDescriptor('tag', '', default: 'a', isArray: true), $option, 'The array option "--tag" takes an array as its default.'];
        yield 'required arg with default'   => [static fn() => new ArgumentDescriptor('name', '', required: true, default: 'x'), $argument, 'The argument "name" is required, so it takes no default.'];
        yield 'array arg scalar default'    => [static fn() => new ArgumentDescriptor('files', '', required: false, default: 'a', isArray: true), $argument, 'The array argument "files" takes an array as its default.'];
        yield 'argument name, line feed'    => [static fn() => new ArgumentDescriptor("name\n", ''), $argument, 'An argument name starts with a letter or a digit'];
        yield 'empty argument name'         => [static fn() => new ArgumentDescriptor('', ''), $argument, 'An argument name starts with a letter or a digit'];
    }

    /** @param class-string<ConsoleException> $failure */
    #[DataProvider('invalidDeclarations')]
    #[Test]
    public function rejectsContradictoryDescriptors(\Closure $declare, string $failure, string $message): void
    {
        $this->expectException($failure);
        $this->expectExceptionMessage($message);

        $declare();
    }

    #[Test]
    public function aMalformedNameIsDataNotTextOfTheMessage(): void
    {
        try {
            new OptionDescriptor('dry run', '');
            self::fail('accepted "dry run"');
        } catch (InvalidOptionDefinitionException $e) {
            self::assertSame('dry run', $e->optionName);
            self::assertStringNotContainsString('dry run', $e->getMessage());
        }
    }

    #[Test]
    public function tellsOptionalArgumentsAndFlags(): void
    {
        self::assertTrue((new ArgumentDescriptor('region', '', required: false))->isOptional());
        self::assertFalse((new ArgumentDescriptor('env', ''))->isOptional());
        self::assertTrue((new OptionDescriptor('force', '', acceptsValue: false))->isFlag());
        self::assertFalse((new OptionDescriptor('tag', ''))->isFlag());
    }

    #[Test]
    public function rejectsDuplicateArgumentNames(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('name', ''));

        $this->expectException(InvalidArgumentDefinitionException::class);
        $this->expectExceptionMessage('[CN_9020] The command already defines the argument "name".');

        $definition->addArgument(new ArgumentDescriptor('name', ''));
    }

    /** Regression: the second option with the same shortcut was unreachable. */
    #[Test]
    public function rejectsDuplicateShortcuts(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addOption(new OptionDescriptor('force', '', shortcut: 'f'));

        $this->expectException(InvalidOptionDefinitionException::class);
        $this->expectExceptionMessage('[CN_9021] The shortcut "-f" of the option "--file" already belongs to "--force".');

        $definition->addOption(new OptionDescriptor('file', '', shortcut: 'f'));
    }

    #[Test]
    public function exposesDeclarationsAsOrderedLists(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('a', ''));
        $definition->addOption(new OptionDescriptor('z', ''));
        $definition->addOption(new OptionDescriptor('b', ''));

        self::assertSame(['a'], array_map(static fn(ArgumentDescriptor $d) => $d->name, $definition->arguments));
        self::assertSame(['z', 'b'], array_map(static fn(OptionDescriptor $d) => $d->name, $definition->options));
    }

    /** Names are spliced into completion scripts, so only inert characters are allowed. */
    #[Group('fail-closed')]
    #[Group('security')]
    #[Test]
    public function commandNamesAndAliasesAreAllowListed(): void
    {
        self::assertSame('cache:warm', (new CommandDescriptor('cache:warm', '', \stdClass::class, aliases: ['cw', 'warm-up']))->name);

        foreach (['deploy $(id)', 'a;b', '-dash', 'quo"te', "warm\n"] as $name) {
            try {
                new CommandDescriptor('ok', '', \stdClass::class, aliases: [$name]);
                self::fail("accepted alias {$name}");
            } catch (InvalidCommandException $e) {
                self::assertSame($name, $e->commandName);
            }
        }
    }
}
