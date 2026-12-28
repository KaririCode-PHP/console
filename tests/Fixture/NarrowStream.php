<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Fixture;

/**
 * A stream that takes a given number of bytes at each write, like a pipe
 * whose reader is slow or a disk that fills up. PHP repeats a short write by
 * itself, so a 0 in the list is what makes fwrite() return a part.
 */
final class NarrowStream
{
    /** What the stream took since the last open(). */
    public static string $written = '';

    /** @var list<int> Bytes that each of the next writes takes; none after the last. */
    private static array $room = [];

    /** @var resource|null The context, which PHP sets on a stream wrapper. */
    public mixed $context = null;

    /** @return resource */
    public static function open(int ...$room): mixed
    {
        if (!in_array('narrow', stream_get_wrappers(), true)) {
            stream_wrapper_register('narrow', self::class);
        }

        self::$written = '';
        self::$room    = array_values($room);

        return fopen('narrow://stream', 'w') ?: throw new \LogicException('The stream did not open.');
    }

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        $part           = substr($data, 0, array_shift(self::$room) ?? 0);
        self::$written .= $part;

        return strlen($part);
    }
}
