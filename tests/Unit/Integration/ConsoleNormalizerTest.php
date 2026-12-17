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
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(ConsoleNormalizer::class)]
final class ConsoleNormalizerTest extends TestCase
{
    public function testACommandRunBecomesRunAndThePathOfTheCommandName(): void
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

    public function testOnlyACommandContextIsAccepted(): void
    {
        $normalizer = new ConsoleNormalizer();

        self::assertTrue($normalizer->canNormalize(self::context('list')));
        self::assertFalse($normalizer->canNormalize(new stdClass()));
    }

    public function testAnotherObjectFailsWith9008(): void
    {
        $this->expectException(UnsupportedRequestException::class);
        $this->expectExceptionCode(9008);
        $this->expectExceptionMessage('ConsoleNormalizer normalizes CommandContext objects only, not stdClass.');

        (new ConsoleNormalizer())->normalize(new stdClass());
    }

    private static function context(string $name): ConcreteCommandContext
    {
        return new ConcreteCommandContext(commandName: $name, input: new ArrayInput(), output: new NullOutput(), command: new StubCommand($name), traceId: TraceId::generate());
    }
}
