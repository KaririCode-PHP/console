<?php

declare(strict_types=1);

namespace KaririCode\Console\Tests\Fixture;

/** A filter that passes the text on and does not add to $consumed, as many do. */
final class SilentFilter extends \php_user_filter
{
    /**
     * @param resource $in
     * @param resource $out
     * @param int      $consumed
     */
    #[\Override]
    public function filter($in, $out, &$consumed, bool $closing): int
    {
        while (($bucket = stream_bucket_make_writeable($in)) !== null) {
            stream_bucket_append($out, $bucket);
        }

        return PSFS_PASS_ON;
    }
}
