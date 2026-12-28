# Contributing

Report a vulnerability as [SECURITY.md](SECURITY.md#reporting-a-vulnerability) says, not in a public issue.

## Requirements

- PHP 8.4 with ext-mbstring and ext-tokenizer, and Composer 2.
- For all the tests: ext-pcntl, ext-posix, `zsh` and `fish` on Linux. A test that misses one of them, or a pseudo-terminal, is skipped. No test needs a service.
- PCOV or Xdebug for `composer mutation`.

## Gates

```bash
composer install     # the runtime packages, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, every suite, security
composer mutation    # MSI and covered MSI of at least 80%
composer security    # audit of the runtime and the toolchain, secret scan, the groups security and fail-closed
kcode test --group=fail-closed   # the tests that send hostile input or a fault and expect a refusal
composer sbom        # CycloneDX 1.5 SBOM
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs ([ADR-015](docs/adr/ADR-015-toolchain-through-kcode.md)). Install the release that `.github/workflows/ci.yml` pins by version and SHA-256.

CI also runs `kcode spec:check`, `kcode perf:audit` and `kcode docs:examples:run`, which runs the PHP examples of the README, of `docs/` and of the docblocks. It runs the unit and integration suites on Windows too: a test that needs `/dev/full` or a pseudo-terminal carries `#[RequiresOperatingSystemFamily('Linux')]`.

## Code rules

They come from the [KaririCode Specification](https://github.com/KaririCode-PHP/specification); the conformance suite checks most of them.

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style, section markers of 72 columns.
- **Type docblocks.** Each states the role, its preconditions, thread-safety and side effects, an example that runs and references, and one tag, `@api` or `@internal`.
- **Types.** Classes are final; value objects and attributes are readonly as well. Enums other than `ConsoleCode` are pure ([ADR-002](docs/adr/ADR-002-exitcode-pure-enum.md)). `Contract\` holds only interfaces, with properties instead of accessors ([ADR-009](docs/adr/ADR-009-interface-properties-over-accessors.md)).
- **Prohibited.** Zero-argument getters, setters that only write a property, `toArray()`/`fromArray()`, magic property or call access, static properties, patterns that end in `$` (use `\z`), positional arguments in a call of three or more.
- **Exceptions.** One final class for each code of `ConsoleCode`, built by named constructors; a new code takes a free number of 9000–9099 ([ADR-019](docs/adr/ADR-019-one-class-per-failure.md)). A message never repeats what the operator typed.
- **Output.** Text from outside goes through `AnsiFormatter::escape()` ([ADR-011](docs/adr/ADR-011-output-encoding-and-escaping.md)). Errors go to `$output->errorOutput`.
- **Telemetry.** A logger, a listener or a callback is called through `Telemetry::send()`, so that its failure does not change the result of a command.
- **Shell.** Only `Prompter` runs a program, `stty`. A name that goes into a completion script passes an allow-list first.
- **Dependencies.** At run time PHP, ext-mbstring, kariricode/contract, kariricode/exception, kariricode/router and two PSR interface packages, nothing else.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4. `tools/complexity-baseline.json` accepts no breach.
- **Tests.** Every bug fix ships with a test that fails without it. When the output of a renderer changes on purpose, `UPDATE_GOLDEN=1 kcode test --filter GoldenOutputTest` writes `tests/Fixture/golden` again; read the difference before you commit it.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status and Date, then Context, Decision, Consequences, Alternatives Considered and References, and get a row in the README. An accepted ADR is not rewritten: add a dated amendment or a new ADR.
- **Texts.** A change of behaviour also changes SPEC-001, the README and the CHANGELOG, in the same commit.
- **Commits** follow Conventional Commits, one for each concern.
- **Releases** follow Semantic Versioning and are signed tags (`git tag -s`).
