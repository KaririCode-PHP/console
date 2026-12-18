<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Unit\Integration;

use KaririCode\Console\Core\ConcreteCommandContext;
use KaririCode\Console\Exception\UnsupportedRequestException;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Integration\ConsoleNormalizer;
use KaririCode\Console\Core\Output\NullOutput;
use KaririCode\Console\Tests\Fixture\StubCommand;
use KaririCode\Console\ValueObject\TraceId;
use KaririCode\Router\Contract\RequestNormalizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(ConsoleNormalizer::class)]
final class ConsoleNormalizerTest extends TestCase
{
    #[Test]
    public function aCommandRunBecomesRunAndThePathOfTheCommandName(): void
    {
        $context = self::context('cache:clear');
        $normalizer = new ConsoleNormalizer();

        $normalized = $normalizer->normalize($context);

        self::assertInstanceOf(RequestNormalizer::class, $normalizer);
        self::assertSame('RUN', ConsoleNormalizer::METHOD);
        self::assertSame(ConsoleNormalizer::METHOD, $normalized->method);
        self::assertSame('/cache:clear', $normalized->uri);
        self::assertSame($context, $normalized->original, 'the context travels as the original request');
    }

    #[Test]
    public function onlyACommandContextIsAccepted(): void
    {
        $normalizer = new ConsoleNormalizer();

        self::assertTrue($normalizer->canNormalize(self::context('list')));
        self::assertFalse($normalizer->canNormalize(new stdClass()));
    }

    #[Test]
    public function anotherObjectFailsWith9008(): void
    {
        try {
            (new ConsoleNormalizer())->normalize(new stdClass());
            self::fail('normalized a stdClass');
        } catch (UnsupportedRequestException $e) {
            self::assertSame(9008, $e->getCode());
            self::assertSame('stdClass', $e->type, 'the type is data, not text of the message (E-047)');
            self::assertStringNotContainsString('stdClass', $e->getMessage());
        }
    }

    private static function context(string $name): ConcreteCommandContext
    {
        return new ConcreteCommandContext(commandName: $name, input: new ArrayInput(), output: new NullOutput(), command: new StubCommand($name), traceId: TraceId::generate());
    }
}
