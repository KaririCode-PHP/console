<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core;

use KaririCode\Console\Exception\UndefinedInputException;
use KaririCode\Console\Exception\InvalidOptionDefinitionException;
use KaririCode\Console\Exception\InvalidArgumentDefinitionException;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConcreteInputDefinition::class)]
final class ConcreteInputDefinitionTest extends TestCase
{
    private ConcreteInputDefinition $definition;

    protected function setUp(): void
    {
        $this->definition = new ConcreteInputDefinition();
    }

    // ── Argument ordering invariants ─────────────────────────────────────

    #[Test]
    public function requiredArgumentAfterOptionalThrows(): void
    {
        $this->definition->addArgument(new ArgumentDescriptor('optional', '', required: false));

        $this->expectException(InvalidArgumentDefinitionException::class);
        $this->expectExceptionMessage('[CN_9020] The required argument "required" follows an optional one.');

        $this->definition->addArgument(new ArgumentDescriptor('required', '', required: true));
    }

    #[Test]
    public function argumentAfterArrayArgumentThrows(): void
    {
        $this->definition->addArgument(new ArgumentDescriptor('files', '', isArray: true));

        $this->expectException(InvalidArgumentDefinitionException::class);
        $this->expectExceptionMessage('[CN_9020] The argument "trailing" follows an array argument, which takes every remaining operand.');

        $this->definition->addArgument(new ArgumentDescriptor('trailing', ''));
    }

    #[Test]
    public function validOrderingIsAccepted(): void
    {
        $this->definition->addArgument(new ArgumentDescriptor('required', '', required: true));
        $this->definition->addArgument(new ArgumentDescriptor('optional', '', required: false));
        $this->definition->addArgument(new ArgumentDescriptor('rest', '', required: false, isArray: true));

        self::assertCount(3, $this->definition->arguments);
    }

    #[Test]
    public function getUnknownArgumentThrows(): void
    {
        $this->expectException(UndefinedInputException::class);
        $this->expectExceptionCode(9023);

        $this->definition->getArgument('ghost');
    }

    // ── Option invariants ────────────────────────────────────────────────

    #[Test]
    public function duplicateOptionThrows(): void
    {
        $this->definition->addOption(new OptionDescriptor('format', ''));

        $this->expectException(InvalidOptionDefinitionException::class);
        $this->expectExceptionMessage('[CN_9021] The command already defines the option "--format".');

        $this->definition->addOption(new OptionDescriptor('format', ''));
    }

    #[Test]
    public function getUnknownOptionThrows(): void
    {
        $this->expectException(UndefinedInputException::class);
        $this->expectExceptionCode(9023);

        $this->definition->getOption('ghost');
    }

    #[Test]
    public function hasArgumentAndHasOption(): void
    {
        $this->definition->addArgument(new ArgumentDescriptor('name', ''));
        $this->definition->addOption(new OptionDescriptor('verbose', '', acceptsValue: false));

        self::assertTrue($this->definition->hasArgument('name'));
        self::assertFalse($this->definition->hasArgument('missing'));
        self::assertTrue($this->definition->hasOption('verbose'));
        self::assertFalse($this->definition->hasOption('missing'));
    }
}
