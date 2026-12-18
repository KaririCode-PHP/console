<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core;

use KaririCode\Console\Exception\InvalidCommandException;
use KaririCode\Console\Core\CommandRegistry;
use KaririCode\Console\Exception\CommandNotFoundException;
use KaririCode\Console\Tests\Fixture\StubCommand;
use KaririCode\Console\ValueObject\CommandDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CommandRegistry::class)]
final class CommandRegistryTest extends TestCase
{
    private CommandRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new CommandRegistry();
    }

    #[Test]
    public function registerAndRetrieveDescriptor(): void
    {
        $descriptor = new CommandDescriptor(
            name: 'greet',
            description: 'Say hello',
            className: StubCommand::class,
        );

        $this->registry->register($descriptor);

        self::assertTrue($this->registry->has('greet'));
        self::assertSame($descriptor, $this->registry->get('greet'));
    }

    #[Test]
    public function aliasesAreResolvedToSameDescriptor(): void
    {
        $descriptor = new CommandDescriptor(
            name: 'list',
            description: 'List commands',
            className: StubCommand::class,
            aliases: ['commands', 'ls'],
        );

        $this->registry->register($descriptor);

        self::assertTrue($this->registry->has('commands'));
        self::assertTrue($this->registry->has('ls'));
        self::assertSame($descriptor, $this->registry->get('ls'));
    }

    #[Test]
    public function getThrowsOnUnknownCommand(): void
    {
        $this->expectException(CommandNotFoundException::class);
        $this->expectExceptionCode(9001);

        $this->registry->get('unknown:command');
    }

    #[Test]
    public function allExcludesHiddenByDefault(): void
    {
        $this->registry->register(new CommandDescriptor(
            name: 'visible',
            description: 'Visible command',
            className: StubCommand::class,
        ));

        $this->registry->register(new CommandDescriptor(
            name: 'hidden',
            description: 'Hidden command',
            className: StubCommand::class,
            hidden: true,
        ));

        $all = $this->registry->all();

        self::assertCount(1, $all);
        self::assertSame('visible', $all[0]->name);
    }

    #[Test]
    public function allIncludesHiddenWhenRequested(): void
    {
        $this->registry->register(new CommandDescriptor(
            name: 'hidden',
            description: 'Hidden',
            className: StubCommand::class,
            hidden: true,
        ));

        self::assertCount(1, $this->registry->all(includeHidden: true));
    }

    #[Test]
    public function allResultIsSortedByName(): void
    {
        foreach (['zebra', 'apple', 'mango'] as $name) {
            $this->registry->register(new CommandDescriptor($name, '', StubCommand::class));
        }

        $names = array_map(fn($d) => $d->name, $this->registry->all());

        self::assertSame(['apple', 'mango', 'zebra'], $names);
    }

    /** Regression: an overridden command stayed reachable through its old aliases. */
    #[Test]
    public function replacingACommandDropsItsOldAliases(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDescriptor('list', 'built-in', \stdClass::class, aliases: ['commands']));
        $registry->register(new CommandDescriptor('list', 'custom', \ArrayObject::class));

        self::assertSame('custom', $registry->get('list')->description);
        self::assertFalse($registry->has('commands'));
    }

    #[Test]
    public function anAliasCannotShadowAnotherCommand(): void
    {
        $registry = new CommandRegistry();
        $registry->register(new CommandDescriptor('list', 'built-in', \stdClass::class));

        try {
            $registry->register(new CommandDescriptor('deploy', 'x', \stdClass::class, aliases: ['list']));
            self::fail('an alias shadowed another command');
        } catch (InvalidCommandException $e) {
            self::assertSame(['list', 'deploy', 'list'], [$e->alias, $e->commandName, $e->owner]);
        }
    }

    #[Test]
    public function reRegisteringTheSameCommandIsIdempotent(): void
    {
        $registry = new CommandRegistry();
        $descriptor = new CommandDescriptor('cache:warm', 'x', \stdClass::class, aliases: ['warm']);
        $registry->register($descriptor);
        $registry->register($descriptor);

        self::assertCount(1, $registry->all());
        self::assertSame('cache:warm', $registry->get('warm')->name);
    }
}
