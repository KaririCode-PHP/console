# ADR-017 — Exit codes by failure family (sysexits, opt-in)

**Status:** Accepted; amended in 6.0.0 (ADR-019)
**Date:** 2026-12-12
**Component:** KaririCode\Console 4.7
**ARFA:** 1.3 (§7.2 protocol adapters; step 13, encodeErrors)

## Context

[Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md)
classifies a failure once, by its kariricode/contract family, and lets each
protocol encode the category. For the command line its decision 5 says:
exit codes follow sysexits(3) and are opt-in, because 1 and 2 are already a
contract for scripts.

Console 4.6 exits 2 for a usage error and 1 for every other failure. A
script cannot tell "try again later" from "fix the input" or "fix the
configuration". Every foreign Throwable becomes 9002, so a `NotFound` of
the application exits like a `TypeError`.

kariricode/exception 2.1 holds the classification (`Category::of()`, its
ADR-005). Console's conformance rule allowed no sibling component but
kariricode/contract.

## Decision

- `ExitCode` gains the seven sysexits(3) cases the matrix of Specification
  ADR-001 uses: `Usage` (64), `DataError` (65), `NoInput` (66), `Software`
  (70), `TempFail` (75), `NoPermission` (77) and `Config` (78).
  `fromInt()` maps their values back. A command may return them.
- `ExitCodePolicy`, a pure enum, has two cases. `Conventional` is the
  default and keeps 2 for a usage error and 1 for any other failure.
  `Sysexits` answers by category:

  | Category | Code |
  |---|---|
  | Validation | 65 `EX_DATAERR` |
  | Protocol | 64 `EX_USAGE` |
  | NotFound | 66 `EX_NOINPUT` |
  | Unauthenticated, PermissionDenied | 77 `EX_NOPERM` |
  | Conflict, ResourceExhausted, DeadlineExceeded, Runtime | 75 `EX_TEMPFAIL` |
  | Configuration | 78 `EX_CONFIG` |
  | ContainerFailure, no family | 70 `EX_SOFTWARE` |

- `Application` takes the policy as `exitCodes`. `forFailure()` encodes each
  Throwable that `run()` catches; `forResult()` passes on what a command
  returned, except that `Sysexits` reports `Invalid` as `Usage`, the
  `EX_USAGE` that `ExitCode` has documented for `Invalid` since 4.0.
- Under `Sysexits`, the usage errors of Console itself exit 64: an unknown
  command (9001), an invalid, missing or surplus argument (9003, 9005) and an
  invalid option (9004). Their families (ADR-014) tell an edge that does not
  know Console what failed; on the command line, the invocation is what is
  wrong. `help` for an unknown command answers through the same policy.
- A foreign Throwable is still reported as 9002, but its own category decides
  the code: a `NotFound` of the application exits 66 and a `TypeError` 70.
- Opt in with `new Application(..., exitCodes: ExitCodePolicy::Sysexits)`,
  `ConsoleServiceProvider::buildApplication(..., exitCodes: ...)`,
  `build(exitCodes: ...)` or the configuration key `console.sysexits = true`.
  An explicit policy wins over the configuration, and only `true` opts in.
- `ObservabilityMiddleware` takes the policy, so `process.exit.code` on a span
  is the status the process returns. It recorded 1 for every Throwable, even
  for a usage error that exits 2.
- kariricode/exception `^2.1` becomes a runtime dependency. It depends only
  on kariricode/contract, so no cycle and no other sibling arrives with it.
  Console reads `Category::of()` instead of repeating the order of the
  families, so the ecosystem keeps one classification. The conformance rule
  names it next to kariricode/contract.
- The text on the terminal does not change with the policy: Console prints
  the message, as ADR-014 decided. The person at the terminal runs the
  process and can read its logs; the generic text of decision 3 of
  Specification ADR-001 is for a remote caller.

## Consequences

- An application that does not opt in exits as before. The one visible
  change is the span of a usage error thrown inside `execute()`: its
  `process.exit.code` is now 2, the status the process returns.
- `ExitCode::fromInt()` returns the new cases for 64, 65, 66, 70, 75, 77 and
  78 instead of `Failure`.
- A `match` over `ExitCode` without a `default` arm must handle the seven new
  cases. Specification 4.6 §32.3 forbids removing or renaming a case within a
  major version, not adding one.
- kariricode/contract `^2.14.1` is required for the families of 2.14.

## Alternatives considered

1. **Repeat the order of the families in Console, keeping kariricode/contract
   as the only sibling.** Rejected: two copies of the same order can drift,
   and the test that would compare them needs kariricode/exception anyway.
2. **Make Sysexits the default.** Rejected: scripts test `$? -eq 2`, which
   Specification ADR-001 protects.
3. **Move Console's usage errors to the `Protocol` family, so the matrix gives
   64.** Rejected: a family is part of the API (§32.3), and an edge with
   `catch (Validation)` would stop catching them.

## References

- [sysexits.h(3head)](https://man7.org/linux/man-pages/man3/sysexits.h.3head.html):
  the values, their descriptions and their 4.0BSD origin; it warns that "the
  choice of an appropriate exit value is often ambiguous".
- [Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md),
  decisions 1, 3 and 5.
- [kariricode/exception ADR-005](https://github.com/KaririCode-PHP/exception/blob/main/docs/adr/ADR-005-failure-classification.md) (`Category`).
- ADR-002 (`ExitCode`), ADR-003 (error codes), ADR-014 (contract families).

## Amendment — 6.0.0 (2026-12-18)

The usage errors are the failures that implement `InvalidArgumentException`
(CN_9003, 9005, 9009, 9010) or `InvalidOptionException` (CN_9004, 9011), now
interfaces, and the unknown command (CN_9001); the rule above is unchanged.
What ADR-019 moved out of them follows its own family: a definition or a
registration the command got wrong (CN_9020 … 9022) is `Configuration` and
exits 1, or 78 under sysexits, where 5.x answered a definition with 2 or 64;
an invalid answer to a prompt (CN_9012) is `Validation` and exits 1, or 65.

## Amendment — 6.2.0 (2026-12-21)

`console.sysexits` opts in with `true` or a word filter_var() reads as true
(`"true"`, `"1"`, `"on"`, `"yes"`), when no schema refuses the word first, as
the one of ConsoleConfigProvider does; absent, null, `false` and the words of false
keep `Conventional`. Any other value is refused with CN_9031. Before, every
value but `true` was `Conventional` without a word, so a `"true"` that came
from the environment did nothing. An explicit policy still wins.
