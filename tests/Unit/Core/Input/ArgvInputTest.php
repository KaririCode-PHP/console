<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Input;

use KaririCode\Console\Exception\UnknownOptionException;
use KaririCode\Console\Core\ConcreteInputDefinition;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\ValueObject\ArgumentDescriptor;
use KaririCode\Console\ValueObject\OptionDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArgvInput::class)]
final class ArgvInputTest extends TestCase
{
    // ── Positional arguments ──────────────────────────────────────────

    #[Test]
    public function parsesPositionalArgument(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('name', 'User name'));

        $input = new ArgvInput(['walmir']);
        $input->parse($definition);

        self::assertSame('walmir', $input->getArgument('name'));
    }

    #[Test]
    public function throwsOnMissingRequiredArgument(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('name', 'Required'));

        $this->expectException(ConsoleException::class);
        $this->expectExceptionCode(9005);

        $input = new ArgvInput([]);
        $input->parse($definition);
    }

    // ── Long options ──────────────────────────────────────────────────

    #[Test]
    public function parsesLongOptionWithEquals(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addOption(new OptionDescriptor('format', 'Format'));

        $input = new ArgvInput(['--format=json']);
        $input->parse($definition);

        self::assertSame('json', $input->getOption('format'));
    }

    #[Test]
    public function parsesLongOptionWithSeparateValue(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addOption(new OptionDescriptor('output', 'Output path'));

        $input = new ArgvInput(['--output', '/tmp/result.txt']);
        $input->parse($definition);

        self::assertSame('/tmp/result.txt', $input->getOption('output'));
    }

    #[Test]
    public function parsesBooleanFlag(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addOption(new OptionDescriptor('verbose', 'Verbose mode', acceptsValue: false));

        $input = new ArgvInput(['--verbose']);
        $input->parse($definition);

        self::assertTrue($input->getOption('verbose'));
    }

    // ── End-of-options sentinel ───────────────────────────────────────

    #[Test]
    public function endOfOptionsSentinelTreatsRemainingTokensAsArguments(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('script', 'Script name'));

        $input = new ArgvInput(['--', '--not-an-option']);
        $input->parse($definition);

        self::assertSame('--not-an-option', $input->getArgument('script'));
    }

    // ── Option default ────────────────────────────────────────────────

    #[Test]
    public function optionDefaultIsAppliedWhenAbsent(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addOption(new OptionDescriptor('env', 'Environment', default: 'production'));

        $input = new ArgvInput([]);
        $input->parse($definition);

        self::assertSame('production', $input->getOption('env'));
    }

    // ── Unknown option ────────────────────────────────────────────────

    #[Test]
    public function throwsOnUnknownLongOption(): void
    {
        $definition = new ConcreteInputDefinition();

        $this->expectException(UnknownOptionException::class);
        $this->expectExceptionCode(9011);

        $input = new ArgvInput(['--ghost']);
        $input->parse($definition);
    }

    // ── Array argument (regression: greedy capture) ───────────────────

    #[Test]
    public function arrayArgumentCapturesAllTokens(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('files', 'Files', required: false, isArray: true));

        $input = new ArgvInput(['a.php', 'b.php', 'c.php']);
        $input->parse($definition);

        self::assertSame(['a.php', 'b.php', 'c.php'], $input->getArgument('files'));
    }

    #[Test]
    public function arrayArgumentFollowsScalarArgument(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('command', 'Command'));
        $definition->addArgument(new ArgumentDescriptor('args', 'Args', required: false, isArray: true));

        $input = new ArgvInput(['build', 'x', 'y', 'z']);
        $input->parse($definition);

        self::assertSame('build', $input->getArgument('command'));
        self::assertSame(['x', 'y', 'z'], $input->getArgument('args'));
    }

    // ── Argument default (regression: parity with options) ────────────

    #[Test]
    public function optionalArgumentDefaultIsApplied(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('env', 'Environment', required: false, default: 'production'));

        $input = new ArgvInput([]);
        $input->parse($definition);

        self::assertSame('production', $input->getArgument('env'));
    }

    #[Test]
    public function tellsWhichValuesItHasAfterParse(): void
    {
        $definition = new ConcreteInputDefinition();
        $definition->addArgument(new ArgumentDescriptor('region', 'Region', required: false, default: 'eu'));
        $definition->addOption(new OptionDescriptor('format', 'Format', default: 'text'));

        $input = new ArgvInput([]);
        self::assertFalse($input->hasArgument('region'), 'nothing is read before parse()');

        $input->parse($definition);

        self::assertTrue($input->hasArgument('region'));
        self::assertFalse($input->hasArgument('format'));
        self::assertTrue($input->hasOption('format'));
        self::assertFalse($input->hasOption('region'));
    }
}
