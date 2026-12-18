# ADR-019 — One Class per Failure

**Status:** Accepted
**Date:** 2026-12-18
**Component:** KaririCode\Console 6.0.0
**ARFA:** 1.3 (P4 isolation at the edge)

## Context

Specification 4.8.1 §8.4 (errata E-073 … E-076) settles the shape of a
failure: each failure a component raises is a `final` class on the base of
its family; its private constructor fixes the code; each public static named
constructor states one rule, and none takes the text, or a part of it, from
its caller; what a handler needs is typed data; the exception is built where
it is thrown. Errata E-047 keeps rejected values out of messages, since
messages reach logs. A call that breaks a component's API is `Configuration`
(E-076).

Console 5.0.0 met the families of ADR-014 but not that shape:

- `ConsoleException` was an abstract class whose eight static factories built
  seven classes; `InvalidArgumentException` carried two codes (9003, 9005).
- The factories took their text from the caller (`$reason`), so 46 call
  sites wrote their own messages, and the messages repeated what the
  operator typed: the unknown command, the unknown option, the surplus
  operand, the value that did not convert (`expects an integer, got 'abc'`).
  `LoggingMiddleware` writes the message of a failure to the log.
- One code covered failures of different families. 9003 was the operator's
  usage error and also a command that defined its arguments wrongly; 9004 the
  same for options; 9002 wrapped a foreign exception and also reported a
  command class that does not exist. A definition the command got wrong was
  answered with exit status 2, the status of a usage error, though only a
  change of the command's code fixes it.
- Nine `throw new \InvalidArgumentException` and four internal
  `\UnexpectedValueException`s raised failures that belong to no family.

## Decision

- **One final class per code.** `ConsoleCode` (`KaririCode\Exception\ErrorCode`,
  prefix `CN`, block 9000–9099) lists 23 codes, and each has one final class
  on a family base of kariricode/exception, built only by its named
  constructors (58 in all). The README and SPEC-001 §13 list them.
- **`ConsoleException` becomes an interface**, implemented by every failure,
  so `catch (ConsoleException $e)` keeps working. `InvalidArgumentException`
  and `InvalidOptionException` become the interfaces of the operator's usage
  errors about arguments and options; `ExitCodePolicy` answers them, as
  before, with 2, or 64 under sysexits (ADR-017).
- **Families follow who fixes the failure (E-075, E-076).** The operator's
  command line keeps its client faults: `NotFound` for an unknown command,
  `Validation` for the usage errors and an invalid answer to a prompt. What
  the command's code got wrong is `Configuration`: a definition (CN_9020,
  9021), a registration (CN_9022), a question for an argument or option the
  definition lacks (CN_9023), a `#[MapInput]` target (CN_9024), a prompt
  without valid choices (CN_9025), a value that is not a stream (CN_9026),
  and the values of a span, a source location and a progress bar (CN_9028 …
  9030). `UnsupportedRequestException` (CN_9008) moves from `Validation` to
  `Configuration`: the router asks `canNormalize()` first, so only a caller
  that skipped it reaches the failure. A secret prompt on a terminal without
  `stty` (CN_9027) is `Configuration`, since only another terminal or
  another way to pass the secret fixes it.
- **Messages state the rule.** A message names, through `quote()`, only an
  argument, an option or a command that the definition or the registry
  holds: `[CN_9004] The option "--env" expects a value.` What the operator
  typed that the command does not define (an unknown command, option,
  shortcut or argument, a surplus operand) and every value are typed data on
  the failure (`$commandName`, `$option`, `$operand`, …), never text of the
  message (E-047). The message of a foreign exception stays on that
  exception, the previous one of CN_9002.
- **The terminal still names the word.** `FailureLine` writes the failure's
  message after that word, as a JSON string: `"--lod": [CN_9011] The command
  defines no option of that name.` For a foreign exception, the next line
  gives its class and message. The terminal is the operator's own; the log
  record keeps the message alone.
- **Messages carry their `[CN_90xx]` tag.** ADR-014 left the tag out because
  the messages were user-facing text with the operator's words in them. They
  are now fixed texts of the rules, the tag lets an operator find the rule in
  the README, and the base of kariricode/exception neutralises control
  characters in the message (CWE-117) and reports the line that called the
  named constructor.

## Consequences

- Breaking: the static factories of `ConsoleException` are gone; the README
  maps each to its named constructor. A `catch` of `ConsoleException`,
  `InvalidArgumentException` or `InvalidOptionException` keeps working; one of
  `CommandExecutionException` no longer takes a missing command class
  (CN_9022), and one of `InvalidArgumentException` no longer takes a definition
  error (CN_9020) or an invalid answer (CN_9012).
- Breaking: a definition the command got wrong now exits 1, or 78 under
  sysexits, instead of 2 or 64; an invalid answer to a prompt exits 1, or 65,
  instead of 2 or 64; a missing command class exits 78 instead of 75 under
  sysexits.
- Fixed: a `bool` parameter of a `#[MapInput]` class read an array value as
  `false`; it is now an invalid value (CN_9003, CN_9004).
- The texts of the messages and of the error output change once, at this
  major; `tests/Unit/Exception/NamedConstructorsTest.php` pins every one.

## References

- KaririCode Specification 4.8.1 §8.4, errata E-047, E-073 … E-076
- kariricode/exception SPEC-001 §4 (family bases), `CODE-BLOCKS.md`
- ADR-003 (codes), ADR-011 (escaping), ADR-014 (families), ADR-017 (exit codes)
- CWE-117, Improper Output Neutralization for Logs
