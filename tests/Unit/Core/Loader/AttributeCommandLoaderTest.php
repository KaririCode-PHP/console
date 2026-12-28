<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Core\Loader;

use KaririCode\Console\Attribute\AsCommand;
use KaririCode\Console\Core\CommandRegistry;
use KaririCode\Console\Exception\ConsoleException;
use KaririCode\Console\Integration\ClassDiscoveryBridge;
use KaririCode\Console\Core\Loader\AttributeCommandLoader;
use KaririCode\Console\Tests\Fixture\Loader\AnnotatedButNotACommand;
use KaririCode\Console\Tests\Fixture\Loader\ClassConstantInAttributeCommand;
use KaririCode\Console\ValueObject\CommandDescriptor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(AttributeCommandLoader::class)]
#[CoversClass(ClassDiscoveryBridge::class)]
#[CoversClass(CommandRegistry::class)]
#[CoversClass(AsCommand::class)]
final class AttributeCommandLoaderTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../Fixture/Loader';

    /** Regression: a `::class` before the declaration made the file invisible. */
    #[Test]
    public function discoversCommandWhoseAttributeUsesAClassConstant(): void
    {
        $commands = (new AttributeCommandLoader([self::FIXTURES]))->load();

        self::assertSame(ClassConstantInAttributeCommand::class, $commands['report:build'] ?? null);
    }

    #[Group('fail-closed')]
    #[Test]
    public function returnsCanonicalNamesOnlyAndSkipsNonCommands(): void
    {
        $commands = (new AttributeCommandLoader([self::FIXTURES]))->load();

        self::assertSame(['report:build'], array_keys($commands));
    }

    /** Regression: loader alias keys + registry expansion listed commands twice. */
    #[Test]
    public function aliasedCommandIsListedOnceAndReachableByAlias(): void
    {
        $registry = new CommandRegistry();
        $registry->addLoader(new AttributeCommandLoader([self::FIXTURES]));

        self::assertSame(['report:build'], array_map(static fn(CommandDescriptor $d) => $d->name, $registry->all()));
        self::assertSame('report:build', $registry->get('rb')->name);
    }

    #[Test]
    public function isWarmOnceItReadTheFiles(): void
    {
        $loader = new AttributeCommandLoader([self::FIXTURES]);
        self::assertFalse($loader->isWarm());

        $loader->load();

        self::assertTrue($loader->isWarm());
    }

    /** @return iterable<string, array{string}> */
    public static function filesWithoutACommand(): iterable
    {
        yield 'a file that returns a value'   => ['<?php return [];'];
        yield 'an anonymous class'            => ['<?php return new class {};'];
        yield 'an interface'                  => ['<?php namespace Acme\Shop; interface Priced {}'];
        yield 'a class in a braced namespace' => ['<?php namespace Acme\Shop { final class Basket {} }'];
        yield 'a class of no namespace'       => ['<?php final class Basket {}'];
        yield 'a declaration cut short'       => ['<?php class'];
        yield 'a namespace without a name'    => ['<?php namespace'];
    }

    /** Discovery reads the name of the class from the text. Only an autoloader that knows the name runs the file. */
    #[DataProvider('filesWithoutACommand')]
    #[Group('fail-closed')]
    #[Test]
    public function aFileWithoutACommandIsSkippedAndNotRun(string $source): void
    {
        $directory = sys_get_temp_dir() . '/kc-console-loader-' . bin2hex(random_bytes(8));
        mkdir($directory);
        file_put_contents($directory . '/File.php', $source);

        try {
            self::assertSame([], (new AttributeCommandLoader([$directory]))->load());
            self::assertNotContains(realpath($directory . '/File.php'), get_included_files());
        } finally {
            unlink($directory . '/File.php');
            rmdir($directory);
        }
    }

    #[Test]
    public function missingDirectoryFailsFast(): void
    {
        $this->expectException(ConsoleException::class);

        (new AttributeCommandLoader([self::FIXTURES . '/nope']))->load();
    }

    #[Group('fail-closed')]
    #[Test]
    public function discoveryBridgeAlsoSkipsNonCommandsAndAliasKeys(): void
    {
        $bridge = new ClassDiscoveryBridge(static fn(string $attribute): array => [
            ClassConstantInAttributeCommand::class,
            AnnotatedButNotACommand::class,
        ]);

        self::assertSame(['report:build' => ClassConstantInAttributeCommand::class], $bridge->load());
        self::assertTrue($bridge->isWarm());
    }
}
