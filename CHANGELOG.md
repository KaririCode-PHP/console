# Changelog

All notable changes to KaririCode\Console are documented here.

## [Unreleased]

### Added

- `InvalidArgumentValueException::notOneOf()`, `InvalidOptionValueException::notOneOf()`, `notAProgramName()` and
  `notGiven()`, `InvalidMapInputTargetException::variadicParameter()`, `unsupportedType()` and `notInTheDefinition()`,
  with the parameter in `$parameter`.

### Changed

- A line break in a cell of `TableFormatter`, or in a file name or a message of `DiagnosticOutput` in the Human format,
  is shown as `^J`. It started a new line and broke the table or the report.
- `InputMapper` refuses a parameter that it cannot fill when the command is configured, with CN_9024: a variadic one,
  and one of an enum, another class or a union without `string` other than `int|float`. An option that is not given,
  and whose parameter has neither a default nor a nullable type, is a usage error (CN_9004, exit code 2); a flag is
  then false, and an option that repeats an empty list. PHP errors ended the command with exit code 1.
- The refusals of `list --format`, `completion` and `completion --program` have new messages, with a code.
- `kariricode/contract` ^3.0 is required, and 2.x is no longer accepted. This package used none of the types that 3.0
  removes, so nothing else changes with it. While another package of a project asks for 2.x, Composer keeps the release
  before this one.

### Fixed

- Ctrl+C and SIGTERM reach a `Signalable` command that waits at a prompt at once, not after a line. The prompt ends
  as at the end of the input, and `confirm()` answers no.
- Ctrl+C or SIGTERM at a password prompt no longer leaves the echo of the terminal off.
- `list`, `completion` and `help` keep the exit code of a refusal when the error output cannot be written.
- A write through a stream filter that does not report its bytes fails on a non-blocking output. It wrote the message
  again, without an end.

### Documentation

- The README, under *Compatibility*, ADR-011 and the new ADR-020 name what 7.1.0 refuses and
  7.0.0 accepted as exceptions to the compatibility promise: a name or an id that ends in a
  line feed, and a message that the output takes only in part.
- SECURITY.md describes the supply chain: why each runtime dependency is needed, how the locks
  are audited, how the SBOM is written and how releases are signed.

## [7.1.0] - 2026-12-28

### Security

- `Prompter::password()` turns the echo of the terminal off before it shows the prompt.
  The prompt came first, so an answer that followed at once could appear in the terminal
  and in its recording: the first characters of a typed one, the whole of one that was
  pasted or sent by a script. When a script answers such a prompt in a terminal that is
  recorded, as in some CI logs, look for the secret in the recordings after the update,
  and replace it if it is there.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
- **A listener that throws on `CommandStarted` no longer stops the command: the command runs.**
  If a listener of your application refuses commands in this way, replace it before you upgrade by a
  middleware that returns a result without calling `$next`. The same holds for a logger that throws on
  the first record of a run (see *Fixed*).
- The tests that inject hostile input or a fault are grouped as `fail-closed`,
  and `composer security` runs them. New tests cover a terminal that cannot hide
  a password and a rejected value that must stay out of logs and spans.
- Development only: CI runs KaririCode DevKit 1.15.0 with its own rule for
  cognitive complexity (Specification 4.10.1, E-099); the limit per method
  stays 15.
- Development only: the Linux CI job checks the signed tag, the source commit,
  the digest and the attestation of the DevKit before it runs it.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Fixed

- A message that the output takes only in part is written to its end, or the command
  fails with CN_9007 and exit code 1, or 75 under sysexits. A report sent to a disk that
  filled up, or to a non-blocking pipe with a slow reader, used to end incomplete with
  exit code 0. On a non-blocking output that is full the command waits for the reader, as
  `echo` does; STDOUT in a terminal is one after `stream_set_blocking(STDIN, false)`. A
  stream filter or a stream wrapper of your own has to report how many bytes it took: what
  it does not report is written again, on a non-blocking output without an end, or fails.
- A failure keeps its exit code when the error output cannot be written, for example a
  closed or full stderr. PHP used to end with 255 instead. Only a refusal that a command
  prints itself, such as that of `list --format=xml`, ends as a failed write then: 1, or 75
  under sysexits. `--version` fails with CN_9007 too, and no longer with a stack trace,
  when it cannot write.
- A command given to `Application::add()`, or registered with a factory, is kept when a
  loader finds its class too, for example in a directory of `scan_paths`. The loader used
  to replace it, and a command with constructor arguments ended on an
  `ArgumentCountError`.
- A logger, a listener or a telemetry callback that throws no longer changes the result
  of a command. A command that had done its work ended with exit code 1, so a scheduler
  could repeat it, and the exception of a command that failed was in no message. Both
  stay now, and stderr gets one line that begins with `Telemetry failed:`.
- A command that names a signal twice in `$subscribedSignals` gives it back when it ends.
  Its handler used to stay, so a later SIGTERM did not stop the process.
- A text from `AnsiFormatter::escape()` that ends in a backslash, for example
  `C:\Users\`, leaves the tag after it alone. The tag was printed, and its style stayed
  on until the end of the message. The escaped text now has a DEL character after that
  backslash, which `AnsiFormatter::format()` removes. An `OutputFormatter` of your own has
  to remove it as well, and a text that you escape but do not write to an `Output` keeps it.
- A line feed at the end is refused, like any other character that is not allowed, in the
  name or an alias of a command, the name of an argument, the name or the shortcut of an
  option, a trace id, a span id and the value of `completion --program`. The completion
  script used to come out broken, with exit code 0.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101).
- The README no longer says that `Prompter::spin()` animates: it prints the
  label, runs the work and prints a check mark.
- `#[Argument]` and `#[Option]` say where their default comes from: the
  constructor parameter. `InputMapper` ignores `required` and `default` of
  `#[Argument]`, and reads neither attribute from a class.
- `ConfiguratorBridge::isDebug()` says that the application reads
  `console.debug`; the package does not.
- The docblocks no longer repeat an old sketch beside the example that runs.
- *Limits* in the README names three weaknesses that 7.0.0 has too: what
  `escape()` leaves in a text, signals at a prompt, and the parameters that the
  DTO mapper does not take.
- The README and SPEC-001 say how to give an option a value that begins with `-`.
- CONTRIBUTING.md says what a change needs: the tools, the checks and the rules
  of the code.
- Reports of vulnerabilities go to one address, that of SECURITY.md; the security
  notes in `docs/security` named another. SECURITY.md also sets targets for the
  correction of a confirmed vulnerability: 7, 30, 90 or 180 days by severity. The
  ASVS assessment and SPEC-001 no longer name tests and classes that are gone.

## [7.0.0] - 2026-12-22

A major release: five methods of `ConfiguratorBridge`, which documented no
exception, throw for a `console` setting of another type (§32.3 of the
Specification). To upgrade, correct the setting the exception names, and check
`debug` and `sysexits` when they come from the environment: they now read
`"false"` as false and `"true"` as true. Nothing else changes.
kariricode/framework accepts this major from 6.4.0 and kariricode/orm from
8.2.0.

### Changed

- **Breaking:** `ConfiguratorBridge` refuses a `console` setting of another
  type with `InvalidSettingException` (CN_9031), which names the setting. It
  used to go on without a word: a `name` or `version` that is not a string
  became the default, a `scan_paths` entry that is not a string was dropped,
  and a `scan_paths` that is not an array became empty. An absent or null
  setting still reads as its default.
- **Breaking:** `debug` and `sysexits` read the boolean words of
  `filter_var()`: true/false, 1/0, on/off and yes/no. A number other than 1
  and 0 is refused. `debug` was cast with `(bool)`, so the text `"false"`
  turned it on; `sysexits` ignored `"true"`.

## [6.1.1] - 2026-12-19

### Changed

- SECURITY.md says how to report a vulnerability and which versions are
  supported. The code is that of 6.1.0.

## [6.1.0] - 2026-12-18

### Added

- `ConsoleServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (the framework's record of its ecosystem integration); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [6.0.1] — 2026-12-18

### Changed

- Requires kariricode/router ^6.0, the release of the router that follows
  KaririCode Specification 4.8.1. The package reads only its `RequestNormalizer` contract and `NormalizedRequest`, which 6.0 keeps as
  they were, so its behaviour does not change; the lock moves to
  kariricode/router 6.0.0 and kariricode/exception 2.2.1.

## [6.0.0] - 2026-12-18

Conformance with KaririCode Specification 4.8.1: one final class per
failure, one named constructor per rule, a family that says who fixes the
failure, and no message that repeats what the operator typed or a value
(ADR-019).

### Changed

- **Breaking:** each code has its own final class on the base of its
  kariricode/contract family, built only by its named constructors: 23 codes
  in `ConsoleCode` (prefix `CN`) and 58 named constructors, such as
  `CommandNotFoundException::notRegistered()` and
  `InvalidOptionValueException::valueMissing()`. `ConsoleException`,
  `InvalidArgumentException` and `InvalidOptionException` become interfaces,
  so a `catch` of them keeps working; the static factories of
  `ConsoleException` are gone, and the README maps each to its named
  constructors.
- **Breaking:** what the command's code got wrong is `Configuration`, not a
  usage error or `Runtime` (E-076): a definition (CN_9020, 9021), a
  registration (CN_9022), a question for an undefined argument or option
  (CN_9023), an `InputMapper` target (CN_9024), a prompt (CN_9025), a value
  that is not a stream (CN_9026), the values of a span, a source location and
  a progress bar (CN_9028 … 9030), and a secret prompt on a terminal without
  `stty` (CN_9027). A definition the command got wrong now exits 1, or 78
  under sysexits, instead of 2 or 64. `UnsupportedRequestException` (CN_9008)
  moves from `Validation` to `Configuration`.
- **Breaking:** an unknown argument (CN_9010), an unknown option or shortcut
  (CN_9011), a surplus operand (CN_9009) and an invalid answer to a prompt
  (CN_9012) have codes of their own; CN_9003 and CN_9004 keep the values of
  arguments and options. An invalid answer exits 1, or 65, instead of 2 or 64.
- **Breaking:** messages state the rule and carry their `[CN_90xx]` tag; what
  the operator typed that the command does not define, and every value, are
  typed data on the failure (`$commandName`, `$option`, `$argumentName`,
  `$operand`, …), not text of the message, which also reaches the log
  (E-047). The error output shows that word before the message, as a JSON
  string, and gives the class and message of an exception the command did
  not catch on the next line (`FailureLine`).
- The SPL exceptions of `CommandDescriptor`, `CommandRegistry`, `Prompter`,
  `CommandSpan`, `TraceId`, `SourceLocation` and `ProgressBar` become the
  `Configuration` failures above; they still extend `\InvalidArgumentException`.
- Tests carry `#[Test]` and no `test` prefix (§19.8); `ExceptionShapeTest`
  and `TestNamesTest` check §8.4 and §19.8, and `NamedConstructorsTest` the
  code, message and data of every named constructor.
- Devkit 1.9.0 in CI, pinned by its SHA-256; `composer.json` declares
  Specification 4.8.1.

### Fixed

- A `bool` parameter of a `#[MapInput]` class read an array value as `false`;
  it is now an invalid value (CN_9003, CN_9004).
- `tools/named-arguments.php` stopped on a `parent::` call of a class it
  cannot load.

## [5.0.0] - 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 4.x | 5.0 |
  |---|---|
  | `KaririCode\Console\Command\` | `KaririCode\Console\Core\Command\` |
  | `KaririCode\Console\Formatter\` | `KaririCode\Console\Core\Formatter\` |
  | `KaririCode\Console\Input\` | `KaririCode\Console\Core\Input\` |
  | `KaririCode\Console\Loader\` | `KaririCode\Console\Core\Loader\` |
  | `KaririCode\Console\Middleware\` | `KaririCode\Console\Core\Middleware\` |
  | `KaririCode\Console\Output\` | `KaririCode\Console\Core\Output\` |
  | `KaririCode\Console\Prompt\` | `KaririCode\Console\Core\Prompt\` |

- The tests mirror the new folders.
- Requires kariricode/router ^5.0, which moved its folders the same way.
- The lock moves to kariricode/contract 2.16.1, kariricode/exception
  2.1.12 and kariricode/router 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [4.8.0] - 2026-12-13

The command line becomes a protocol of kariricode/router, the last of the
request/response protocols ARFA 1.3 §6.2 asks for at the Core level.

### Added
- `Integration\ConsoleNormalizer`, the router's `RequestNormalizer` for a
  `CommandContext`: `RUN` and `/<command name>`, the context as the original
  request; `ConsoleNormalizer::METHOD` (ADR-018).
- 9008, `UnsupportedRequestException` (`Validation`), for an object that is
  not a `CommandContext`.
- ADR-018; the README's *Routing a command*; SPEC-001 §13 and §14.

### Changed
- Requires kariricode/router `^4.2`.
- QD-V460-COMPLIANCE measured again, on the CI run of pull request #9; no
  mutant escapes in the new code.

## [4.7.0] - 2026-12-12

Exit codes by failure family, the command-line encoding of the
protocol-agnostic error model (KaririCode Specification ADR-001). Opt-in:
nothing changes for an application that does not ask for it.

### Added
- `ExitCode::Usage` (64), `DataError` (65), `NoInput` (66), `Software` (70),
  `TempFail` (75), `NoPermission` (77) and `Config` (78), the sysexits(3)
  codes of the matrix; a command may return them.
- `Enum\ExitCodePolicy`: `Conventional` (default: 2 for a usage error, 1 for
  any other failure) and `Sysexits` (the code of the failure's category, as
  kariricode/exception classifies it; 64 for a usage error) (ADR-017).
- `Application::$exitCodes` (constructor argument `exitCodes`),
  `ConsoleServiceProvider::build(exitCodes:)`,
  `ConsoleServiceProvider::buildApplication(..., exitCodes:)`,
  `ConfiguratorBridge::getExitCodePolicy()` and the configuration key
  `console.sysexits` (`ConsoleConfigProvider`, default `false`).
- `ObservabilityMiddleware` takes the policy as its second argument;
  `ConsoleServiceProvider` passes the application's.
- `kariricode/exception` ^2.1 as a runtime dependency; it depends only on
  kariricode/contract. ADR-017; ADR-002 amendment.

### Changed
- `kariricode/contract` ^2.14.1 (was ^2.12), for the families of 2.14.
- `ExitCode::fromInt()` returns the new cases for 64, 65, 66, 70, 75, 77 and
  78 instead of `Failure`.
- `help` for an unknown command answers through the policy: 1 by default,
  64 under `Sysexits`.

### Fixed
- The span of a usage error thrown inside `execute()` recorded
  `process.exit.code` 1 while the process exited 2; it records the status the
  process returns.

### Documentation
- SPEC-001 4.7.0: §3.3 and §3.4 (exit codes by policy), the error codes of
  §13 with their families and the inventory of §16, which still listed the
  4.5.0 tree.

## [4.6.0] - 2026-11-27

First import into KaririCode-PHP/console. It completes the contract items
4.5.0 deferred and moves the toolchain to KaririCode Devkit.

### Added
- `kariricode/contract` ^2.12 as a runtime dependency.
- `ConsoleServiceProvider` implements the contract's `DI\ServiceProvider`:
  `register()` binds `Application` as a singleton built on first
  resolution; `boot()` does nothing (ADR-016).
- `Provider\ConsoleConfigProvider` implements
  `Configuration\ConfigProvider` under the key `console` (`name`,
  `version`, `scan_paths`, `debug`).
- `Application::DEFAULT_NAME` and `DEFAULT_VERSION`, the single source of
  the defaults the bridge and the providers fall back to.
- `CommandLoaderException` (9006, `Configuration`) and `OutputWriteException`
  (9007, `Runtime`).
- ADR-014 (contract exception families), ADR-015 (toolchain through kcode),
  ADR-016 (contract DI and configuration providers), ADR-003 amendment
  (registry of record in kariricode/exception).

### Changed
- `ConsoleException` is abstract and implements
  `KaririCode\Contract\Exception\ExceptionInterface`; each factory returns a
  final class with exactly one contract family: 9001 `NotFound`, 9002 and
  9007 `Runtime`, 9003 to 9005 `Validation`, 9006 `Configuration`. Codes and
  messages are unchanged.
- The toolchain comes from KaririCode Devkit, pinned in `devkit.php`, and
  runs the root configs (ADR-015): `require-dev` is gone, `composer.lock`
  holds the runtime only, and `composer security` also audits the
  toolchain. CI on Linux installs kcode 1.2.1 by version and SHA-256; the
  Windows job runs the suite with the same PHPUnit.

### Measured
- 365 tests, 812 assertions; PHPStan max, Psalm level 1, PER-CS and §13
  complexity: 0 findings; covered MSI at least 80% in CI.

## [4.5.0] - 2026-10-02

Cross-chat alignment with Spec v4.3.3 and with what the rest of the ecosystem
expects of Console. Items that need `kariricode/contract` 2.11.0 (exception
families, `DI\ServiceProvider`, `Configuration\ConfigProvider`) wait for that
release: Packagist has only v2.8.6.

### Breaking (unpublished line)
- `LoggingBridge` and `EventDispatcherBridge` removed: `Instrumentation` takes a
  PSR-3 `LoggerInterface` and a PSR-14 `EventDispatcherInterface` (§31,
  principle 16; ADR-013). Events are objects: `CommandStarted`,
  `CommandFinished`, `CommandFailed`.
- `CommandContext` gains `$traceId`; `CommandSpan` gains `traceId` and `spanId`.

### Added
- `TraceId` (W3C trace-id from `random_bytes()`): every log record, event and
  span of a run shares it (E-021).
- `tools/named-arguments.php` and the §30 conformance rule; 171 call sites
  converted, each name validated by PHPStan.
- §17 documentation: usage examples (C4) on every class, "Side effects:" notes
  (C3) on the 19 side-effecting types, both enforced by conformance rules.
- ADR-013; ADR-003 records the Parser range collision (`PS-9000-9999`).

### Changed
- Spec declared as `4.3.3`; citations updated.
- CI actions pinned by full commit SHA (§32): `actions/checkout` v4.4.0,
  `shivammathur/setup-php` 2.37.2.
- Runtime dependencies: `psr/log` ^3.0 and `psr/event-dispatcher` ^1.0; the
  conformance rule now allows PHP, extensions, PSR contracts and
  `kariricode/contract`.

### Measured
- 351 tests, 781 assertions; PHPStan max, Psalm level 1, PER-CS and §13
  complexity: 0 findings; 1,657 mutants, covered MSI 82%; conformance 26 checks,
  28/28 planted violations caught.

## [4.4.0] - 2026-09-30

Aligns Console with **KaririCode Spec v4.3.2** — the current revision, whose
section numbers differ from V4.0 — and closes the items left open by the
cross-chat review of 4.3.2.

### Decided with evidence
- **ARFA key.** `extra.kariricode.arfa` is the form the current spec defines
  (§4). ORM, Authorization, Template, I18n, CLI and Tenancy still use the older
  `extra.arfa` (V4.0 §14) and would migrate per §33. Added `asvs` (L1, see
  `docs/security/SECURITY.md`) and `"spec": "4.3.2"`.
- **Version.** `kariricode/console` is not published on Packagist (checked
  2026-09-30), so no one consumes 4.x: no major bump is owed, and the provider
  move below lands before the first release.

### Breaking (unpublished line)
- `ConsoleServiceProvider` moved to `KaririCode\Console\Provider` (§31 structure).

### Added — §29 quality gate
- Scripts named as §29.1 defines them: `phpstan`, `cs-check`, `complexity`,
  `test`, `test-conformance`, `infection`, `psalm`, `security` (+ `sbom`, `check`).
- PER Coding Style (PHP-CS-Fixer); Psalm at error level 1; complexity budgets
  (`tools/complexity.php` + cognitive-complexity rule); Infection (covered MSI 82%);
  secret scan; CycloneDX SBOM; `security` test group; `composer.lock` committed.
- `docs/security/SECURITY.md` (threat model, ASVS L1 scope), ADR-012,
  `.github/workflows/ci.yml` (Linux + Windows; not yet run).
- Conformance: no static properties; ADR citations and relative links resolve;
  ASVS level and spec version declared.

### Security
- **Passwords were trimmed**, so a secret with surrounding spaces silently became
  a different secret. Only the line terminator is removed now (ASVS V6.2.8).
- ASVS 5.0.0 Level 1 assessment (`docs/security/ASVS-5.0-L1-assessment.md`):
  all 70 Level 1 requirements — 14 applicable and met, 56 not applicable — with
  every ID checked against OWASP's official CSV; `SECURITY.md` policy at the root.

### Fixed
- Complexity budgets: `Application::dispatch()` (cyclomatic 18, cognitive 19)
  now delegates to the new `GlobalOptions` Value Object; `ArrayInput::parse()`,
  `InputMapper::resolveParameter()`, `OptionDescriptor::__construct()` and
  `AttributeCommandLoader::extractClassName()` split into named steps.
- Untyped comparator closures in `CommandRegistry::all()`; `MiddlewarePipeline`
  now carries `\Closure(CommandContext): CommandResult`.
- Documentation claims that contradicted the spec: "§E3 — no backed enums"
  (E-003 permits backing for external contracts), ARFA P2/P3 on the pipeline,
  registry, loaders and attributes, and citations of nonexistent sections.
  All citations now use Spec v4.3.2 numbering.

### Tests
- Golden-output tests (`tests/Fixture/golden`) and `GlobalOptionsTest` (gaps found by
  mutation testing): covered MSI 74% → 82%.

### Measured
- 346 tests, 758 assertions; PHPStan max, Psalm level 1, PER-CS: 0 findings;
  1,662 mutants, covered MSI 82%.

## [4.3.2] - 2026-09-28

Completion behaviour verified in the real shells (4.3.x only checked that the
scripts parse and cannot execute embedded code), plus two fail-open spots.

### Fixed
- **zsh: subcommand options never completed.** The top-level
  `_arguments '*: :->args'` consumed words starting with `-`, so
  `app deploy --<Tab>` offered nothing. Now the canonical subcommand idiom
  `'*:: :->args'` + `$line[1]`, and the function localises the variables
  `_arguments -C` assigns (`curcontext`, `state`, `state_descr`, `line`,
  `opt_args`), as the zsh completion system expects of callers.
- **bash: names containing `:` did not complete.** `COMP_WORDS` is split on
  `COMP_WORDBREAKS`, which contains `:`, so `app cache:w<Tab>` saw three words.
  The script now splits the line on whitespace and trims the colon prefix
  readline will not replace (the approach of bash-completion's
  `__ltrim_colon_completions`).
- **`PromptResult::asInt()` / `asBoolean()` failed open:** `"1.9"` became 1,
  `"abc"` the default, and typos like `"treu"` became `false`. Both now reject
  malformed answers (9003); an empty answer still yields the default/`false`.
  `asBoolean()` now accepts exactly `InputMapper`'s vocabulary (it lacked
  `on`/`off`, although the 4.2.2 changelog said they matched).
- **Registry:** replacing a command (same name) left its old aliases pointing
  at the replaced one, and an alias could silently shadow another command.
  Replacing now drops the old aliases; a shadowing alias is rejected.

### Tests
- `CompletionBehaviourTest`: the same scenarios in real bash (interactive shell
  in a pseudo-terminal, readline word splitting), real zsh (`zpty` + `compinit`,
  candidates captured from `compadd`) and fish (`complete -C`). Reverting the
  generator fixes makes exactly the three regression scenarios fail.
- Boolean vocabulary parity between `PromptResult` and `InputMapper`; registry
  replacement and shadowing; strict `asInt()`.

### Measured
- 309 tests, 656 assertions; coverage 95.0% of lines, 80.4% of methods.

## [4.3.1] - 2026-09-28

Follow-up review driven by tools not used in 4.3.0: code coverage (PHP 8.4.26
+ PCOV) and Psalm 6.19. Coverage showed which paths no test executed; each
fix below comes from one of those paths or from a Psalm finding.

### Fixed
- **Commands discovered by loaders were never run by any test.**
  `Application::instantiate()` (the path for every loader-registered command)
  reported a missing class as `Command "App\X" is not registered`, naming a
  class as a command. Both broken cases now fail against the command name
  (9002, exit 1): "class … does not exist" / "… does not implement Command".
- **Tables misaligned when cells contain markup or ANSI:** widths were measured
  on the raw string (`<b>x</b>`), not on what is printed. `list` passes command
  descriptions straight into the table.
- **ProgressBar on non-terminals:** every `advance()` wrote a `\r` redraw, packing
  hundreds of updates into one line of a CI log. Undecorated outputs now get one
  line per 10% step (or one line on `finish()` without a total). Also:
  `finish()` is idempotent, invalid `total`/`barWidth` are rejected, and the
  spinner index no longer grows without bound.
- `phpunit.xml.dist` set `beStrictAboutCoverageMetadata`, which marked 89 tests
  risky — and failed the run — whenever a coverage driver was installed.
- `InputMapper` reported booleans in errors as `""`/`"1"`; now `false`/`true`.
- `AnsiFormatter::escape()` and `SignalMiddleware` hardened where analysers
  disagree about `mb_ord()` / `pcntl_signal_get_handler()` return types.

### Added
- Psalm 6.19 at error level 2 (`psalm.xml`, `composer psalm`, part of
  `composer check`). Suppressed only: PHP 8.4 interface/virtual hooked
  properties (not yet modelled by Psalm) and the intentional `stty` calls.
- `#[\Override]` on the 49 methods implementing a contract (PHP 8.3); the
  engine verifies each at compile time.
- Tests: loader-instantiated commands; password prompt through a real
  pseudo-terminal (the secret is not echoed; `stty` settings restored — the test
  was shown to fail with echo left on); ProgressBar modes; dedicated tests for
  `Verbosity`, `CommandResult`, `TimingMiddleware`; application-level `help`;
  `list` table alignment; `Prompter::spin()`; float coercion.

### Measured
- 280 tests, 594 assertions; line coverage 85.3% → 94.9%, methods 66% → 79.9%.
  Remaining uncovered lines are trivial predicates, the Windows branch, and
  paths exercised only in child processes, which in-process coverage cannot see.

## [4.3.0] - 2026-09-28

Deep-review round 3 — the first round executed on a real runtime (PHP 8.4.23,
PHPUnit 11.5, PHPStan 2.2, bash/zsh/fish). Several defects below were
introduced by earlier review rounds and are marked as such.

> ⚠ **Versioning.** This release changes public contracts (see *Breaking*).
> If 4.2.x was published to Packagist, publish this as **5.0.0** (SemVer §8).

### Breaking
- Contracts expose PHP 8.4 interface properties instead of accessors (ADR-009):
  `Command::$name`, `$description`; `CommandContext::$commandName`, `$input`,
  `$output`, `$command`; `Input::$arguments`, `$options`, `$tokens`,
  `$interactive`; `InputDefinition::$arguments`, `$options`;
  `Output::$verbosity`, `$decorated`, `$errorOutput`;
  `OutputFormatter::$decorated`; `Signalable::$subscribedSignals`;
  `Application::$name`, `$version`, `$registry`; `ProgressBar::$current`,
  `$total`; `BufferedOutput::$buffer`.
- `InteractiveHelper` renamed to `Prompter` (Spec §17: no Helper names).
- `DiagnosticOutput(Output, DiagnosticFormat)` and
  `diagnostic(Severity, string, ?SourceLocation)` replace the string format
  flag and separate file/line/column parameters.
- `ConsoleServiceProvider(?ConfiguratorBridge, ?CommandLoader, Instrumentation)`;
  bridges take `\Closure` (pass `$service->method(...)`).
- `ConsoleOutput` composes stdout/stderr `StreamOutput`s; `StreamOutput` is final.
- `OutputFormat::fromString()` → `OutputFormat::parse(): ?self` (fails closed).
- `ExitCode::fromInt()` maps unknown non-zero statuses to `Failure`, not `Invalid`.
- Usage errors (9003–9005) exit **2**; `--debug` is no longer a global flag.
- `#[MapInput(autoRegister)]` and `ConfiguratorBridge::getLoaderCacheTtl()` removed
  (neither was used by anything).
- `ArrayInput` exposes values only after `parse()`, like `ArgvInput`.
- Default application version is `UNKNOWN` (it leaked the library version).

### Security
- **Command injection in `completion` (CWE-78):** `--program` was spliced raw into
  the generated script; `x;cmd;#` ran `cmd` when the script was sourced. Now
  allow-listed. fish output also escaped backslashes and collapses newlines (a
  newline broke out of a `#` comment into code). Command names are allow-listed.
- **GitHub workflow-command injection:** `DiagnosticOutput` did not percent-encode
  messages, so a newline could emit a second command. Encoded per `@actions/toolkit`.
- **Terminal escape injection (CWE-150):** user input echoed in errors reached the
  terminal with ESC/CR intact and could forge markup. `AnsiFormatter::escape()`.
- Passwords fail closed when a terminal cannot hide input; echo restored in `finally`.

### Fixed
- **Signals never worked:** no `pcntl_async_signals()`, so handlers never ran and
  SIGTERM was swallowed. Previous handlers are now saved and restored; a declined
  signal gets its previous treatment (ADR-008).
- **CJK tables misaligned:** `mb_str_pad()` counts characters, not columns — the
  round-1 fix was wrong. Cells are padded by `mb_strwidth()`.
- **Global flags after `--` were consumed** and `--debug` hijacked commands' own
  option (both introduced in 4.2.1). `--` now ends global-flag scanning; reserved
  names/shortcuts are validated.
- Formatter deleted unknown `<…>` and did not nest styles.
- Errors went to stdout; they now go to `Output::$errorOutput` (stderr).
- `help <command>` showed no arguments or options.
- `list --format=json` went through the formatter; `json_encode()` failure → `TypeError`;
  unknown formats silently fell back to a table.
- Loader skipped files with `Foo::class` before the declaration and listed aliased
  commands twice; `ClassDiscoveryBridge` accepted non-`Command` classes.
- `ArgvInput`: short array options overwrote instead of appending; `-xyz` dropped
  `yz` (grouped flags now follow POSIX Guideline 5); `--flag=value` and surplus
  operands were silently ignored.
- `ArrayInput`: no argument defaults, unknown names accepted, `(bool) 'false'` was true.
- `InputMapper`: `abc`/`1.5`/`nope` silently became defaults; `#[Option(isArray)]` ignored.
- `Prompter::select()` picked the last choice for out-of-range answers;
  `multiselect()` read `a,b` as the first choice.
- `BufferedOutput` never formatted and printed newlines in quiet mode;
  `ProgressBar` threw on negative steps and right-padded the percentage.
- Colour ignored `NO_COLOR`/`TERM=dumb` and was always off on Windows.
- `posix_kill(getmypid())` could become `posix_kill(0)` (whole process group).
- Built-in command descriptions had three sources of truth; `add()` ignored
  `#[AsCommand]` aliases and `hidden`.

### Added
- `-h/--help` and `-V/--version` (GNU Coding Standards §4.8).
- `EventMiddleware` (wires the previously unused `EventDispatcherBridge`),
  `ObservabilityMiddleware`, `ObservabilityBridge`, `CommandSpan`, `Instrumentation`
  — ARFA P5 metrics and spans per OTel CLI conventions (ADR-010).
- `DiagnosticFormat`, `Shell`, `SourceLocation`; descriptor validation.
- `phpunit.xml.dist` (strict), `phpstan.neon` (level max), `.gitattributes`;
  `composer.json`: `ext-mbstring`, suggestions, `extra.kariricode.arfa` (level 1).
- ADR-009, ADR-010, ADR-011; amendments to ADR-001–008.

### Tests (17 → 37 files)
- Unit, Integration (real processes, pseudo-terminal, three shells) and
  Conformance (20 Spec V4.0 rules, each proven by a planted violation).
- `@covers` doc-comments → `#[CoversClass]` (removed in PHPUnit 12).

### Documentation
- ARFA conformance corrected to **Level 1** (P1, P4, P5). Earlier docs claimed P2/P3,
  which require Level 2. No ASVS level is declared (no assessment performed).

## [4.2.2] - 2026-03-10

Deep-review round 2 — parser correctness and error observability.

### Fixed
- **Array positional arguments now capture every token.** The parser advanced the
  argument index after each positional, so an array argument (`files*`) kept only its
  first token and silently dropped the rest. Array arguments are now greedy — subsequent
  positionals feed the same slot.
- **Optional argument defaults are now applied.** Options honored their `default`, but
  arguments did not: an optional argument left off the command line returned null instead
  of its declared default. Arguments and options are now symmetric.

### Changed
- `LoggingMiddleware` now logs command errors: a command that throws is recorded via
  `logCommandError()` (previously dead code) before the exception is re-thrown, so a
  crashing command no longer leaves only a "start" record with no terminal entry.
- `InputMapper` bool coercion accepts `y`/`on` in addition to `1`/`true`/`yes`, matching
  `PromptResult::asBoolean()`.

### Tests (16 → 17 files)
- ArgvInputTest: array-argument greedy capture, array-after-scalar, optional-argument default.
- LoggingMiddlewareTest: success path logs start+finish; error path logs start+error and
  re-throws without a finish record.

## [4.2.1] - 2026-03-09

Deep-review pass — functional gaps, consistency, and test coverage.

### Added
- Global CLI flags wired into `Application::dispatch()`: `-q`/`--quiet`, `-v`/`--verbose`,
  `-vv`, `-vvv`/`--debug` set output verbosity; `-n`/`--no-interaction` disables prompts.
  These were previously parsed by `Verbosity::fromFlag()` but never consumed, so passing
  them to a command raised "unknown shortcut".
- Six new test suites: ApplicationDispatchTest, ConcreteInputDefinitionTest,
  TableFormatterTest, SeverityTest, DiagnosticOutputTest, AnsiFormatterTest (10 → 16 files).

### Changed
- `Application::run()` now catches any `Throwable` from a command (or middleware), wraps it
  via `executionFailed()` (original preserved as `$previous`), and returns a clean failure —
  a misbehaving command can no longer emit a PHP fatal.
- `ConsoleServiceProvider::build()` accepts optional name/version overrides; `buildApplication()`
  now passes its `$name`/`$version` through instead of silently dropping them.
- `Verbosity::fromFlag()` returns `?self` (null when the token is not a verbosity flag)
  instead of silently defaulting to `Normal`.
- `CommandResult::invalid()` accepts `durationMs` for parity with `success()`/`failure()`.
- `CompletionCommand` promoted to `final readonly class` (consistency with Help/List).

### Removed
- `CommandDescriptor::matchesName()` — dead code; alias resolution lives solely in
  `CommandRegistry` key registration (single source of truth, YAGNI).

## [4.2.0] - 2026-03-08

### Added
- `DiagnosticOutput` — structured diagnostic emission (human/github/json) via decorator pattern (ADR-006)
- `Severity` pure enum — Error, Warning, Info, Hint with ANSI colour, GitHub annotation, and ordinal comparison
- `CompletionCommand` V4.2 — per-command option and argument completion for bash, zsh, and fish shells
- Proper POSIX shell escaping in completion scripts (`shellEscape()` replaces `addslashes()`)
- Multi-byte safe table rendering via `mb_strwidth()` / `mb_str_pad()` (PHP 8.3+)
- ADR-006, ADR-007, ADR-008 documentation

### Changed
- `Application::dispatch()` — command name token is now stripped before parse(), preventing it from consuming the first positional argument slot
- `Application::dispatch()` — removed dead `method_exists()` check (getTokens is on the Input interface)
- `CommandRegistry::ensureLoaded()` — now propagates aliases and hidden from `#[AsCommand]` metadata
- `ConfiguratorBridge` — lazy config resolution (ARFA 1.3 P3); was eager in constructor
- `InteractiveHelper` — injectable `$inputStream` for testability; was hardcoded to STDIN
- `ProgressBar::buildIndeterminate()` — spinner index mutation moved to `redraw()` (build methods are now pure)
- `BufferedOutput` / `StreamOutput` — `PHP_EOL` → `"\n"` for cross-platform console consistency
- `ConsoleServiceProvider` — default version updated to 4.2.0
- Section markers normalized to 72 display columns across all files

### Fixed
- `AnsiFormatter` docblock — removed false claim of RGB/256-color support
- `DiagnosticOutput::countBuffered()` docblock — removed misleading "for a given severity" text
- `CommandDescriptor` docblock — stale `Application::instantiate()` reference → `instantiateFromDescriptor()`

### Spec V4.0 Compliance
- `CommandDescriptor` promoted to `final readonly class` (value object rule)
- `MapInput` attribute — `final class` → `final readonly class`; `\Attribute` → `use Attribute`
- `InputDefinition` contract — docblock corrected from "Read-only view" to "mutable builder / read-only schema"
- Documentation reorganized: `docs/architecture/` → `docs/adr/`, `docs/specs/` → `docs/spec/`

## [4.1.0] - 2026-03-06

### Added
- `MiddlewarePipeline` — immutable, composable command middleware (ADR-005)
- `CommandMiddleware` contract — `handle(CommandContext, callable $next): CommandResult`
- `ConcreteCommandContext` — immutable dispatch context
- `TimingMiddleware`, `LoggingMiddleware`, `SignalMiddleware` — default middleware stack
- `Signalable` contract and `Signal` pure enum — opt-in POSIX signal handling (ADR-008)
- `InteractiveHelper` — text, password, confirm, select, multiselect, spin prompts (ADR-007)
- `PromptResult` — immutable value object distinguishing user input from defaults
- `InputMapper` — readonly DTO hydration via constructor reflection (ADR-004)
- `MapInput` attribute — marks DTO classes for InputMapper
- `CompletionCommand` — shell tab-completion for bash, zsh, fish
- `ConsoleServiceProvider` — wires Application with default middleware stack

## [4.0.0] - 2026-03-06

### Added
- Initial V4.0 release — ARFA 1.3 / Spec V4.0 compliance
- Interface-based command architecture (`Command` contract, no base class)
- `CommandRegistry` with lazy-loading `CommandLoader` chain (ADR-001)
- `ExitCode` pure enum with `exitCode(): int` accessor (ADR-002)
- Semantic exception factories — error codes 9000–9099 (ADR-003)
- `AnsiFormatter` — XML-style markup to ANSI escape sequences
- `TableFormatter`, `ProgressBar` — terminal formatters
- `ArgvInput`, `ArrayInput` — token-based and array-based input parsing
- Integration bridges: ClassDiscovery, Configurator, EventDispatcher, Logging
- `HelpCommand`, `ListCommand` built-in commands

### Changed (from V3.1)
- Minimum PHP version: 8.4 (was 8.3)
- Architecture: ARFA 1.3 (was 1.2)
- Specification: Quality Directive V4.0 (was V3.2)
- All value objects: `final readonly class`
- All enums: pure (no backed values)
- Ecosystem bridges: callable duck-typing (no hard deps)
