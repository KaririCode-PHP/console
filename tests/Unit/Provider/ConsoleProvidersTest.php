<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Provider;

use KaririCode\Console\Core\Application;
use KaririCode\Console\Core\CommandRegistry;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Exception\ConsoleCode;
use KaririCode\Console\Exception\InvalidSettingException;
use KaririCode\Console\Integration\ConfiguratorBridge;
use KaririCode\Console\Provider\ConsoleConfigProvider;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\Console\Tests\Fixture\RecordingContainer;
use KaririCode\Contract\Configuration\ConfigProvider;
use KaririCode\Contract\DI\ServiceProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConsoleServiceProvider::class)]
#[CoversClass(ConsoleConfigProvider::class)]
#[CoversClass(ConfiguratorBridge::class)]
#[CoversClass(Application::class)]
final class ConsoleProvidersTest extends TestCase
{
    #[Test]
    public function serviceProviderImplementsTheContract(): void
    {
        self::assertInstanceOf(ServiceProvider::class, new ConsoleServiceProvider());
        self::assertInstanceOf(ConfigProvider::class, new ConsoleConfigProvider());
    }

    #[Test]
    public function registerBindsApplicationAsALazySingleton(): void
    {
        $reads = 0;
        $configurator = new ConfiguratorBridge(static function () use (&$reads): array {
            $reads++;

            return ['name' => 'di-app', 'version' => '2.0'];
        });
        $container = new RecordingContainer();

        (new ConsoleServiceProvider(configurator: $configurator))->register($container);

        self::assertSame([Application::class], array_keys($container->bindings));
        self::assertTrue($container->bindings[Application::class]['singleton']);
        self::assertSame(0, $reads, 'register() binds and never resolves');

        $first = $container->get(Application::class);
        $second = $container->get(Application::class);

        self::assertInstanceOf(Application::class, $first);
        self::assertSame($first, $second);
        self::assertSame(['di-app', '2.0'], [$first->name, $first->version]);
        self::assertTrue($first->registry->has('list'), 'the built-in commands are registered');
        self::assertSame(1, $reads);
    }

    #[Test]
    public function bootHasNothingToWire(): void
    {
        $container = new RecordingContainer();
        $provider = new ConsoleServiceProvider();
        $provider->register($container);
        $provider->boot();

        self::assertSame([Application::class], array_keys($container->bindings));
        self::assertFalse($container->has(CommandRegistry::class));
    }

    #[Test]
    public function configProviderDeclaresTheKeysConsoleReads(): void
    {
        $provider = new ConsoleConfigProvider();

        self::assertSame('console', $provider->namespace());
        self::assertSame(
            ['name' => 'KaririCode Console', 'version' => 'UNKNOWN', 'scan_paths' => [], 'debug' => false, 'sysexits' => false],
            $provider->defaults(),
        );
        self::assertSame(
            ['name' => 'string', 'version' => 'string', 'scan_paths' => 'array', 'debug' => 'bool', 'sysexits' => 'bool'],
            $provider->schema(),
        );
        self::assertSame(array_keys($provider->defaults()), array_keys($provider->schema()));
    }

    #[Test]
    public function explicitNameAndVersionWinOverConfiguration(): void
    {
        $configurator = new ConfiguratorBridge(static fn(): array => ['name' => 'cfg', 'version' => '1.0']);

        $app = (new ConsoleServiceProvider(configurator: $configurator))->build('explicit', '3.0');

        self::assertSame(['explicit', '3.0'], [$app->name, $app->version]);
    }

    /** ADR-017: Sysexits only when asked; an explicit policy wins over configuration. */
    #[Test]
    public function sysexitsIsOptInThroughConfigurationOrTheFactories(): void
    {
        $sysexits = new ConfiguratorBridge(static fn(): array => ['sysexits' => true]);

        self::assertSame(ExitCodePolicy::Sysexits, $sysexits->getExitCodePolicy());
        self::assertSame(ExitCodePolicy::Sysexits, (new ConsoleServiceProvider(configurator: $sysexits))->build()->exitCodes);
        self::assertSame(ExitCodePolicy::Conventional, (new ConsoleServiceProvider(configurator: $sysexits))->build(exitCodes: ExitCodePolicy::Conventional)->exitCodes);
        self::assertSame(ExitCodePolicy::Conventional, (new ConsoleServiceProvider())->build()->exitCodes);
        self::assertSame(ExitCodePolicy::Sysexits, ConsoleServiceProvider::buildApplication(exitCodes: ExitCodePolicy::Sysexits)->exitCodes);
        self::assertSame(['Tool', '2.0'], [ConsoleServiceProvider::buildApplication('Tool', '2.0', ExitCodePolicy::Sysexits)->name, ConsoleServiceProvider::buildApplication('Tool', '2.0')->version]);
    }

    #[Test]
    public function everyBuiltInCommandIsRegistered(): void
    {
        $app = ConsoleServiceProvider::buildApplication();

        foreach (['help', 'list', 'completion'] as $name) {
            self::assertTrue($app->registry->has($name), $name);
        }
    }

    #[Test]
    public function scanPathsAreAListWhateverTheirKeys(): void
    {
        $bridge = new ConfiguratorBridge(static fn(): array => ['scan_paths' => ['app' => 'src/A', 7 => 'src/B']]);

        self::assertSame(['src/A', 'src/B'], $bridge->getScanPaths());
    }

    /** The same words as getBool() of kariricode/configurator: "false" is false. */
    #[DataProvider('booleanSettings')]
    #[Test]
    public function aFlagReadsABooleanOrItsWords(mixed $value, bool $expected): void
    {
        $bridge = new ConfiguratorBridge(static fn(): array => ['debug' => $value, 'sysexits' => $value]);

        self::assertSame($expected, $bridge->isDebug());
        self::assertSame($expected ? ExitCodePolicy::Sysexits : ExitCodePolicy::Conventional, $bridge->getExitCodePolicy());
    }

    /** @return iterable<string, array{mixed, bool}> */
    public static function booleanSettings(): iterable
    {
        yield 'true' => [true, true];
        yield 'the word true' => ['true', true];
        yield 'one' => ['1', true];
        yield 'false' => [false, false];
        yield 'the word false' => ['false', false];
        yield 'zero' => ['0', false];
        yield 'an empty text' => ['', false];
        yield 'null reads as the default' => [null, false];
    }

    /** @param \Closure(ConfiguratorBridge): mixed $read */
    #[DataProvider('settingsOfAnotherType')]
    #[Test]
    public function aSettingOfAnotherTypeIsRefusedByName(string $key, mixed $value, \Closure $read): void
    {
        $bridge = new ConfiguratorBridge(static fn(): array => [$key => $value]);

        try {
            $read($bridge);
            self::fail('the setting was accepted');
        } catch (InvalidSettingException $failure) {
            self::assertSame(ConsoleCode::InvalidSetting, $failure->errorCode);
            self::assertSame('console.' . $key, $failure->setting);
        }
    }

    /** @return iterable<string, array{string, mixed, \Closure(ConfiguratorBridge): mixed}> */
    public static function settingsOfAnotherType(): iterable
    {
        yield 'name' => ['name', 42, static fn(ConfiguratorBridge $bridge): string => $bridge->getApplicationName()];
        yield 'version' => ['version', 1.5, static fn(ConfiguratorBridge $bridge): string => $bridge->getApplicationVersion()];
        yield 'scan_paths as a text' => ['scan_paths', 'src', static fn(ConfiguratorBridge $bridge): array => $bridge->getScanPaths()];
        yield 'scan_paths with a number' => ['scan_paths', ['src/A', 42], static fn(ConfiguratorBridge $bridge): array => $bridge->getScanPaths()];
        yield 'debug' => ['debug', 'maybe', static fn(ConfiguratorBridge $bridge): bool => $bridge->isDebug()];
        yield 'debug as an array' => ['debug', [], static fn(ConfiguratorBridge $bridge): bool => $bridge->isDebug()];
        yield 'sysexits' => ['sysexits', 'maybe', static fn(ConfiguratorBridge $bridge): ExitCodePolicy => $bridge->getExitCodePolicy()];
    }

    #[Test]
    public function defaultsMatchWhatTheBridgeAndApplicationFallBackTo(): void
    {
        $defaults = (new ConsoleConfigProvider())->defaults();
        $bridge = new ConfiguratorBridge(static fn(): array => []);
        $application = new Application(new CommandRegistry());
        $built = ConsoleServiceProvider::buildApplication();

        self::assertSame($defaults['name'], $bridge->getApplicationName());
        self::assertSame($defaults['version'], $bridge->getApplicationVersion());
        self::assertSame($defaults['scan_paths'], $bridge->getScanPaths());
        self::assertSame($defaults['debug'], $bridge->isDebug());
        self::assertSame($defaults['sysexits'], $bridge->getExitCodePolicy() === ExitCodePolicy::Sysexits);
        self::assertSame(ExitCodePolicy::Conventional, $application->exitCodes);
        self::assertSame(ExitCodePolicy::Conventional, $built->exitCodes);
        self::assertSame([$defaults['name'], $defaults['version']], [$application->name, $application->version]);
        self::assertSame([$defaults['name'], $defaults['version']], [$built->name, $built->version]);
    }
}
