# ADR-020 — A Message Is Written Whole, or the Write Fails

**Status:** Accepted
**Date:** 2026-12-29 (records a decision of 7.1.0, 2026-12-28)
**Component:** KaririCode\Console 7.1
**ARFA:** 1.3 (no principle claimed)

## Context

PHP's `fwrite()` may take only a part of a message, for example when a disk
fills up or when a non-blocking output has a slow reader. `StreamOutput` failed
only when `fwrite()` returned `false`. When it returned a smaller number, the
rest was lost and the command could end with exit code 0, so a script or a
scheduler took an incomplete report as a good one.

## Decision

- `StreamOutput` writes what is left until the stream has the whole message.
- When the stream takes nothing more, `write()` throws `OutputWriteException`
  (CN_9007), and the command ends with exit code 1, or 75 under sysexits
  (ADR-017).
- While a non-blocking stream is full, `write()` waits for the reader, as `echo`
  does.
- `StreamOutput` counts what PHP reports. A stream filter or a stream wrapper of
  the application therefore reports how many bytes it took.
- This is an exception to the compatibility promise. 7.0.0 returned from a write
  that the stream took only in part, and KaririCode Specification 4.11.0 §32.3
  does not allow a minor version to narrow what it accepts. The README names it
  under *Compatibility*. The change did not wait for 8.0, because until then an
  incomplete report could end with exit code 0.

## Consequences

- A command that loses a part of its output no longer ends with exit code 0,
  unless it catches the exception itself.
- A reader that never reads holds the command (README, *Limits*).
- A filter that does not report its bytes makes the write fail, although the
  stream has the text. On a non-blocking stream the text is written again,
  without an end.

## References

- PHP manual, `fwrite()`, `php_user_filter::filter()` (`$consumed`) and
  `streamWrapper::stream_write()`.
- ADR-014 (`OutputWriteException`), ADR-017 (exit codes); SPEC-001 §6.2.

## Amendment — 7.2.0 (2027-01-01)

- A filter that does not report its bytes makes the write fail on a non-blocking stream
  too. `write()` compares the position of the stream before and after: when it moved, the
  stream was not full, and writing the text again would have no end.
