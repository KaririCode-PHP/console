# SPEC-001 — KaririCode Console Architecture

| Field | Value |
|---|---|
| Version | 7.1.0 |
| Status | Accepted |
| ARFA | 1.3 — **Level 1 (Structural)**: P1, P4, P5 |
| Standard | KaririCode Specification 4.11.0 · ARFA 1.3 |
| Runtime | PHP ^8.4, `ext-mbstring`, `kariricode/contract` ^2.14.1, `kariricode/exception` ^3.0, `kariricode/router` ^6.0 (ADR-018), `psr/log`, `psr/event-dispatcher`; optional `ext-pcntl`, `ext-posix`, `ext-tokenizer` |
| Error codes | 9000–9099, prefix CN: one final class per code (ADR-003, ADR-019) |

---

## §1 Scope

A terminal command framework that depends only on PSR interfaces and the
KaririCode contracts and failure classification: command registration and
discovery, POSIX-style argument parsing, a middleware pipeline, styled and
structured output, interactive prompts, signal delivery, shell completion,
and telemetry hooks. It targets short-lived CLI processes (ARFA Level 1).

## §2 Architecture Overview

```
bin/app ──► Application::dispatch(Input tokens, Output)
              │  global flags, `--`, --help/--version (§3)
              ▼
            Application::run(name, Input, Output) ── never throws
              │
              ├─ CommandRegistry ◄── loaders (explicit, #[AsCommand], ClassDiscovery)
              ├─ Command::configure(ConcreteInputDefinition) + reserved-option check
              ├─ Input::parse(definition)            (ArgvInput / ArrayInput, §5)
              ▼
            MiddlewarePipeline (outermost first, §7)
              Observability → Logging → Events → Signal → Timing → Command::execute()
              ▼
            CommandResult ──► exit status (0 / 1 / 2; sysexits(3) under
                              ExitCodePolicy::Sysexits, §3.4)

Output: stdout for results; Output::$errorOutput (stderr) for diagnostics (§6)
```

## §3 Dispatch

### §3.1 Grammar — `Application::dispatch(Input, Output): int`

```
app [global-flags] [command] [command-options/arguments]
```

| Token | Effect |
|---|---|
| `-h`, `--help` | Runs `help` for the command (or the application) instead of executing it |
| `-V`, `--version` | Prints `name version`, exits 0, or as `run()` does when the output cannot be written (CN_9007) |
| `-q`, `--quiet` | `Verbosity::Quiet` |
| `-v`, `-vv`, `-vvv`, `--verbose` | `Verbose`, `VeryVerbose`, `Debug`, `Verbose` |
| `-n`, `--no-interaction` | Prompts return their defaults |
| `--` | Ends global-flag scanning (POSIX Guideline 10). Later tokens reach the command verbatim; the terminator is forwarded so the command parser treats them as operands too. A command name may follow it. |

The first non-flag token names the command; with none, `list` runs. Global
flags are recognised anywhere before `--`. `--debug` is **not** global (it
was briefly in 4.2.1–4.2.2 and hijacked commands' own `--debug` options).
`-h/--help` and `-V/--version` follow GNU Coding Standards §4.8.

### §3.2 Reserved option names

Commands may not declare the long options `help`, `quiet`, `verbose`,
`version`, `no-interaction` or the shortcuts `h`, `q`, `v`, `V`, `n`. A
collision is reported when the command is run (`InvalidOptionDefinitionException`,
CN_9021, a `Configuration` failure: exit 1, or 78 under sysexits) rather than
letting `dispatch()` silently swallow the command's option.

### §3.3 `Application::run(string, Input, Output): CommandResult`

`run()` resolves, configures, parses and executes through the pipeline and
never throws. Every failure becomes a `CommandResult` plus a message on
`$output->errorOutput`. When that output cannot be written, the message is
lost and the result stays:

| Condition | Exit (`Conventional`) | Exit (`Sysexits`) | Code |
|---|---|---|---|
| Unknown option or shortcut, value given to a flag, missing value, surplus operand, unknown or missing argument, invalid typed value | 2 (`Invalid`) | 64 (`Usage`) | CN_9003, 9004, 9005, 9009, 9010, 9011 |
| Unknown command | 1 (`Failure`) | 64 (`Usage`) | CN_9001 |
| A definition or a registration the command got wrong | 1 (`Failure`) | 78 (`Config`) | CN_9020, 9021, 9022 |
| Any other `Throwable` from a command or middleware | 1 (`Failure`) | by category (§3.4) | CN_9002 when foreign (original kept as `getPrevious()`) |

Exit status 2 for usage errors follows the GNU/bash convention. The error
output shows the failure's line: its message, after the word of the command
line it is about when the command does not define that word (an unknown
command, option or argument, a surplus operand), as a JSON string
(`"--lod": [CN_9011] The command defines no option of that name.`). The
message never repeats that word, since messages also reach logs (E-047,
ADR-019). For a foreign Throwable the next line gives its class and message.
Error text is always escaped (§6.3); the origin (`Class at file:line`) is
added at `-v` and the stack trace at `-vvv`. The text does not depend on the
policy.

### §3.4 Exit codes by failure — `ExitCodePolicy` (ADR-017)

`Application::$exitCodes` decides the exit code of a failure. `Conventional`
is the default. `Sysexits` is opt-in (`exitCodes:` on `Application`,
`ConsoleServiceProvider::build()` and `buildApplication()`, or
`console.sysexits = true`) and encodes the category that
`KaririCode\Exception\Category::of()` gives the Throwable, as the CLI column of
Specification ADR-001 states:

| Category | Exit |
|---|---|
| Validation | 65 `DataError` (`EX_DATAERR`) |
| Protocol | 64 `Usage` (`EX_USAGE`) |
| NotFound | 66 `NoInput` (`EX_NOINPUT`) |
| Unauthenticated, PermissionDenied | 77 `NoPermission` (`EX_NOPERM`) |
| Conflict, ResourceExhausted, DeadlineExceeded, Runtime | 75 `TempFail` (`EX_TEMPFAIL`) |
| Configuration | 78 `Config` (`EX_CONFIG`) |
| ContainerFailure, no family | 70 `Software` (`EX_SOFTWARE`) |

A foreign Throwable is classified itself, not its CN_9002 wrapper. Console's
own usage errors exit 64 whatever their family, and `ExitCode::Invalid`
returned by a command is reported as `Usage`. Any other `ExitCode` a command
returns, including the sysexits cases, passes unchanged under both policies.

## §4 Command Contract

```php
use KaririCode\Console\Contract\Input;
use KaririCode\Console\Contract\InputDefinition;
use KaririCode\Console\Contract\Output;
use KaririCode\Console\Enum\ExitCode;

interface Command
{
    public string $name { get; }
    public string $description { get; }
    public function configure(InputDefinition $definition): void;
    public function execute(Input $input, Output $output): ExitCode;
}
```

Identity is exposed through PHP 8.4 interface properties, not accessors
(ADR-009). Implementations are services (`final class`), typically with
virtual get hooks: `public string $name { get => 'greet'; }`.
`Application::add()` honours `#[AsCommand]` aliases and `hidden`, exactly
as loaders do. Registering an existing name replaces that command and drops
its old aliases; an alias may not shadow another command's name or alias. A
loader does the same with each class it finds, except when the command of that
name has the same class and a factory, as one given to `add()` has: it would
lose its constructor arguments. Command names and aliases must match
`^[A-Za-z0-9][A-Za-z0-9:._-]*\z` because they are spliced into generated
shell code (§10).

## §5 Input

### §5.1 `ArgvInput` (IEEE Std 1003.1-2017 XBD §12.2 + GNU long options)

| Form | Meaning |
|---|---|
| `--opt=value`, `--opt value` | long option with a value; one that begins with `-` needs the first form |
| `--flag` | long flag (`--flag=x` is rejected) |
| `-o value`, `-ovalue` | short option with a value; one that begins with `-` needs the second form |
| `-abc` | grouped flags; the last may take the rest (`-abofile`) or the next token (Guideline 5) |
| `--` | end of options |
| `-` | an operand (conventionally stdin) |

Array options accumulate across long and short forms; an array argument
consumes all remaining operands. Unknown options, values given to flags,
missing values and surplus operands are rejected, never ignored.

### §5.2 `ArrayInput`

Enforces exactly the rules above (unknown names CN_9010/9011, required 9005,
defaults, array normalisation, strict flag booleans), so a command tested
with `ArrayInput` behaves as it will from a shell. Like `ArgvInput`, values
exist only after `parse()`. It has no tokens, so use `run()`, not
`dispatch()`.

### §5.3 Definition invariants

`ConcreteInputDefinition` rejects duplicate argument names, duplicate
option shortcuts, a required argument after an optional one, and anything
after an array argument. Descriptors validate themselves (Value Objects,
Specification §5.2): option shortcut is one letter or digit; a flag is never an
array and has no truthy default; a required argument has no default; array
defaults are arrays. Each breach is a `Configuration` failure the command's
code fixes (CN_9020 for arguments, CN_9021 for options; E-076).

### §5.4 `InputMapper`

`registerInto(Dto::class, $definition)` from `configure()`, then
`map(Dto::class, $input)` in `execute()`. Values are passed to the
constructor in one call, so the DTO is a `final readonly` DPO (ADR-004).
Coercion is strict: `int` via `FILTER_VALIDATE_INT`, `float` via
`FILTER_VALIDATE_FLOAT`, `bool` from `1/0, true/false, yes/no, y/n,
on/off`; anything else raises CN_9003 for an argument and CN_9004 for an
option instead of falling back to a default. A class that does not exist,
is not marked `#[MapInput]`, declares no constructor, or has a variadic parameter
or one to fill of another type than text, number, yes/no or list raises CN_9024,
also from `registerInto()`. An option that is not given raises CN_9004 when its
parameter has no default and is not nullable; a flag is then false and an option
that repeats an empty list.

## §6 Output

### §6.1 Contract

`Output` exposes `$verbosity { get; set; }`, `$decorated { get; set; }`,
`$errorOutput { get; }` and `write()` / `writeln()` / `newLine()`.
`newLine(n)` writes nothing for `n <= 0` and obeys verbosity.

### §6.2 Implementations

| Class | Behaviour |
|---|---|
| `ConsoleOutput` | Composes two `StreamOutput`s: stdout, and stderr as `$errorOutput`; settings kept in sync |
| `StreamOutput` | One stream; fails with CN_9026 on a non-stream, and with CN_9007 when the stream does not take the whole message (a closed pipe, a full disk) or a filter does not report its bytes; while a non-blocking stream is full it waits, as `echo` does |
| `BufferedOutput` | Same formatter and verbosity rules; `$buffer` holds what a user would see |
| `NullOutput` | Discards; reads as `Quiet`, undecorated |
| `DiagnosticOutput` | Decorator adding structured diagnostics (§6.5) |

`TableFormatter` measures cells as printed (markup rendered, ANSI ignored,
wide glyphs as two columns; an accent that is a character of its own and an
emoji made of several count as too many). `ProgressBar` redraws in place only on a
decorated output; elsewhere it writes one line per 10% step, or one line on
`finish()` when the total is unknown.

### §6.3 Markup and escaping (ADR-011)

Styles: `<info>`, `<comment>`, `<question>`, `<e>`, `<b>`, `<u>`. Only
these are markup; any other `<…>` is literal text. Styles nest (closing one
restores the enclosing styles) and unclosed styles are reset at the end of
the message. `\<` renders `<`.

`AnsiFormatter::escape()` must wrap every untrusted string embedded in
markup: it escapes `<`, scrubs invalid UTF-8, and shows control characters other
than tab and line feed (CWE-150), those of ASCII (ESC, CR, …) in caret notation
and those of the C1 range as U+FFFD. Bidirectional characters stay. After a
backslash at the end of the text it puts a DEL, which `format()` removes, so that
the backslash does not escape the tag that follows. Every other `OutputFormatter`
has to undo both escapes too.

### §6.4 Colour detection

In order: `NO_COLOR` set and non-empty → off (no-color.org); `TERM=dumb`
→ off; Windows → only with VT100 processing; otherwise only when the stream
is a TTY.

### §6.5 Diagnostics (ADR-006)

`diagnostic(Severity, string, ?SourceLocation)` in `DiagnosticFormat::Human`
(`file:line:col: ERROR message`), `GitHub` (workflow commands, with `%`, CR,
LF, and in properties `:` and `,`, percent-encoded so a finding cannot
inject commands) or `Json` (buffered, flushed as one array). `Human` shows a line
break of the file name or the message as `^J`, so a finding stays one line;
`TableFormatter` does the same in a cell.

## §7 Middleware Pipeline (ADR-005)

The first middleware added is the outermost. `ConsoleServiceProvider`
wires: `ObservabilityMiddleware` (span covers everything) →
`LoggingMiddleware` → `EventMiddleware` → `SignalMiddleware` →
`TimingMiddleware` (innermost, so every outer layer sees the duration of
`execute()` alone). Logging, events and observability are present only
when `Instrumentation` (§14) has their logger, dispatcher or bridge. Middleware that
observe failures re-throw; `run()` converts them (§3.3).

What a logger, a listener or a telemetry callback throws is no failure of the
command: the result or the exception of the command stays, and the error output
gets the line `Telemetry failed: <class>: <message>`, escaped (§6.3). An
exception of a `CommandStarted` listener does not stop the command either; a
middleware does, by returning a result without calling `$next`.

## §8 Signals (ADR-008)

For a `Signalable` command, `SignalMiddleware` enables
`pcntl_async_signals()`, saves each previous disposition, installs
handlers, and restores dispositions and the async flag in `finally`.
`handleSignal()` returning `true` means handled; `false` gives the signal
the treatment it would have had without the command: a previous PHP handler
is called directly, `SIG_IGN` ignores it, `SIG_DFL` terminates the process
by that signal (status 128 + N). Without PCNTL the middleware is a no-op. At a
prompt, SIGINT and SIGTERM reach the command at once and end the prompt (§9); in
a read of the command itself a signal is handled after the line, because PHP
starts the interrupted read again.

## §9 Prompts (ADR-007)

`Prompter` (renamed from `InteractiveHelper`): `text`, `password`,
`confirm`, `select`, `multiselect`, `spin`. Non-interactive input returns
defaults without reading. Choices are validated: malformed or out-of-range
answers are re-asked up to three times, then rejected (CN_9012). A password on
a terminal whose echo cannot be disabled is refused (CN_9027, fail closed); the
echo is off before the prompt appears and is restored in `finally`, and when SIGINT
or SIGTERM arrives, before the signal reaches its handler or ends the process. After
one of the two a prompt returns what it returns at the end of the input, but
`confirm()` returns false. On Windows consoles there is no `stty`, so `password()`
refuses on a terminal: pipe the secret or read it from the environment.
`PromptResult::asInt()`/`asBoolean()` reject malformed answers (CN_9012) and
share `InputMapper`'s boolean vocabulary.

## §10 Built-in Commands

| Command | Behaviour |
|---|---|
| `help [command]` | Application: global options and commands. Command: description, usage synopsis, arguments, options with defaults, aliases |
| `list [--format=table\|json\|plain] [--filter=prefix] [--all]` | Unknown format → exit 2; JSON is emitted verbatim (escaped from markup) |
| `completion [bash\|zsh\|fish] [--program=name]` | Program name allow-listed; free text quoted per shell (POSIX `'\''` for bash/zsh, `\\`/`\'` for fish, zsh spec metacharacters escaped) and collapsed to one line. bash re-splits the line on whitespace and trims the colon prefix (names like `cache:warm`); zsh uses the `'*:: :->args'` subcommand idiom with the `_arguments` variables localised |

## §11 ARFA 1.3 Conformance — Level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable state | ✅ | Value Objects and DPOs are `final readonly`; mutable services expose state via `private(set)` or contract-declared setters (conformance tests) |
| P4 Protocol agnosticism | ✅ | Contracts carry no STDIN/STDOUT; `ArrayInput`/`BufferedOutput` run commands with no terminal; parity test with `ArgvInput` |
| P5 Continuous observability | ✅ | Structured logs (`LoggingMiddleware`, PSR-3), lifecycle events (`EventMiddleware`, PSR-14), duration histogram and one span per command (`ObservabilityBridge`, OTel CLI conventions, ADR-010) |
| P2 Reactive composition | — not claimed | Requires `Result` composition on a persistent runtime (Level 2) |
| P3 Adaptive context | — not claimed | Requires a MAPE-K loop (Level 2); lazy loading is not P3 |

Declared in `composer.json` → `extra.kariricode.arfa = {version: 1.3, level: 1}`.
ASVS 5.0 level 1 is declared there too; the assessment is
[docs/security/ASVS-5.0-L1-assessment.md](../security/ASVS-5.0-L1-assessment.md).

## §12 Specification 4.11.0 Compliance

`tests/Conformance/SpecConformanceTest.php` turns these rules into checks
over `src/`, each reporting every offender by name. Each rule was proven to
fail on a planted violation (21 mutations, 21 caught).

| Rule | Spec |
|---|---|
| `declare(strict_types=1)` in every file; `@package` matches the namespace | §30, ecosystem |
| Pure enums (backing only for an external contract, E-003); typed class constants | §10, §30 |
| Value Objects and attributes are `final readonly` | §5 |
| Public mutable state only through `private(set)`, a hook, or a contract-declared `{ set; }` | §18 |
| No zero-argument `get*()` (exception: `ConfiguratorBridge`, lazy I/O cannot live in hooks, §11); no trivial `get/is/has/set` accessors | §18 |
| No `toArray`/`fromArray`/`jsonSerialize`, no `…Interface`, no `Manager/Helper/Util`, no `__get/__set/__call` | §18 |
| Inheritance ≤ 2 levels in the package; classes `final` unless extended in-package | §18 |
| `Contract\` holds only interfaces; summaries describe roles, not "Represents a" | §17 |
| Error codes inside 9000–9099, one final class per code | ADR-003, ADR-019 |
| Runtime requires only `php`, `ext-*`, PSR contracts, `kariricode/contract`, `kariricode/exception` (ADR-017) and `kariricode/router` (ADR-018); ARFA and ASVS levels and spec version declared | §28, §31, §4 |
| Usage example per class (C4); "Side effects:" on side-effecting types (C3) | §17 |
| Named arguments at call sites with 3+ arguments or ambiguous booleans (`tools/named-arguments.php`) | §30 |
| Section markers exactly 72 columns | ecosystem |

Gates: G1 automated checks (PHPUnit, PHPStan max, conformance) pass;
G4 conformance level declared; G5 zero known antipatterns (enforced above).

## §13 Error Codes (9000–9099)

Each code has its own final class on the base of its kariricode/contract
family (`KaririCode\Exception`); its private constructor fixes the code, and
each named constructor states one rule (Specification 4.8.1 §8.4, ADR-019).
`ConsoleException` is the interface of all of them; `InvalidArgumentException`
and `InvalidOptionException` are the interfaces of the usage errors, which
`ExitCodePolicy` answers with 2, or 64 under sysexits. Messages read
`[CN_9001] …`; what the operator typed that the command does not define, and
every value, are typed data on the failure, never text of the message (E-047).

| Code | Class | Named constructors | Family |
|---|---|---|---|
| CN_9001 | `CommandNotFoundException` | `notRegistered()` | `NotFound` |
| CN_9002 | `CommandExecutionException` | `threw()` | `Runtime` |
| CN_9003 | `InvalidArgumentValueException` (`InvalidArgumentException`) | `notAnInteger()`, `notANumber()`, `notYesOrNo()`, `notASingleValue()`, `notOneOf()` | `Validation` |
| CN_9004 | `InvalidOptionValueException` (`InvalidOptionException`) | `takesNoValue()`, `valueMissing()`, `notAnInteger()`, `notANumber()`, `notYesOrNo()`, `notASingleValue()`, `notOneOf()`, `notAProgramName()`, `notGiven()` | `Validation` |
| CN_9005 | `MissingArgumentException` (`InvalidArgumentException`) | `notGiven()` | `Validation` |
| CN_9006 | `CommandLoaderException` | `directoryMissing()` | `Configuration` |
| CN_9007 | `OutputWriteException` | `cannotOpen()`, `writeFailed()` | `Runtime` |
| CN_9008 | `UnsupportedRequestException` | `notACommandContext()` | `Configuration` |
| CN_9009 | `UnexpectedOperandException` (`InvalidArgumentException`) | `beyondTheArguments()` | `Validation` |
| CN_9010 | `UnknownArgumentException` (`InvalidArgumentException`) | `notDefined()` | `Validation` |
| CN_9011 | `UnknownOptionException` (`InvalidOptionException`) | `notDefined()`, `notAShortcut()` | `Validation` |
| CN_9012 | `InvalidAnswerException` | `notYesOrNo()`, `notAnInteger()`, `noValidChoice()` | `Validation` |
| CN_9020 | `InvalidArgumentDefinitionException` | `malformedName()`, `requiredWithDefault()`, `defaultNotAList()`, `alreadyDefined()`, `afterArrayArgument()`, `requiredAfterOptional()` | `Configuration` |
| CN_9021 | `InvalidOptionDefinitionException` | `malformedName()`, `malformedShortcut()`, `flagWithDefault()`, `defaultNotAList()`, `alreadyDefined()`, `shortcutTaken()`, `globalOptionClaimed()` | `Configuration` |
| CN_9022 | `InvalidCommandException` | `malformedName()`, `aliasTaken()`, `classMissing()`, `notACommand()` | `Configuration` |
| CN_9023 | `UndefinedInputException` | `argumentNotDefined()`, `optionNotDefined()` | `Configuration` |
| CN_9024 | `InvalidMapInputTargetException` | `classMissing()`, `notMarked()`, `noConstructor()`, `variadicParameter()`, `unsupportedType()`, `notInTheDefinition()` | `Configuration` |
| CN_9025 | `InvalidPromptException` | `noChoices()`, `defaultOutsideChoices()` | `Configuration` |
| CN_9026 | `InvalidStreamException` | `notAnOpenStream()` | `Configuration` |
| CN_9027 | `HiddenInputUnavailableException` | `noStty()` | `Configuration` |
| CN_9028 | `InvalidTraceException` | `malformedTraceId()`, `malformedSpanId()`, `spanEndsBeforeStart()` | `Configuration` |
| CN_9029 | `InvalidSourceLocationException` | `lineBelowOne()`, `columnWithoutLine()`, `columnBelowOne()` | `Configuration` |
| CN_9030 | `InvalidProgressBarException` | `negativeTotal()`, `widthBelowOne()` | `Configuration` |
| CN_9031 | `InvalidSettingException` | `notAString()`, `notABoolean()`, `notAListOfPaths()` | `Configuration` |

## §14 Integration Bridges

All bridges take `\Closure`s (pass `$service->method(...)`), so Console has
no hard dependency on sibling packages while non-callables fail at
construction.

| Bridge | Purpose |
|---|---|
| `ConfiguratorBridge` | Lazy `console` config: `name`, `version`, `scan_paths` (wired to `AttributeCommandLoader`), `debug`, `sysexits`; a value of another type is CN_9031 |
| `ClassDiscoveryBridge` | `CommandLoader` over an external scanner; keeps only `Command` implementations |
| `ObservabilityBridge` | histogram `(name, seconds, attributes)` and span export `(CommandSpan)` |
| `Instrumentation` | Parameter object with the PSR-3 logger, the PSR-14 dispatcher and the `ObservabilityBridge` |

`ConsoleNormalizer` is not a bridge: it implements kariricode/router's
`RequestNormalizer`, the protocol abstraction of ARFA 1.3 §7, and turns a
`CommandContext` into `RUN /<command name>` (ADR-018). Console requires
kariricode/router for it.

## §15 Verification (4.5.0) — Spec v4.3.3 §29 Quality Gate

Measured with PHP 8.4.23 (static) and PHP 8.4.26 + PCOV; tools and choices in ADR-012.

| §29.1 check | Command | Result |
|---|---|---|
| Static analysis | `composer phpstan` | PHPStan level max over `src` + `tests`: 0 errors; cognitive complexity ≤ 15 |
| Code style | `composer cs-check` | PER Coding Style: clean |
| Complexity | `composer complexity` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4: within budgets |
| Tests | `composer test` | 351 tests, 781 assertions, 0 failures (1 skip: the "PCNTL absent" path on a host that has PCNTL); stable across random orders and both runtimes |
| Mutation | `composer infection` | 1,657 mutants; covered MSI 82% (threshold 80%) |
| Conformance | `composer test-conformance` | 26 checks, including §17 C3/C4 and §30 named arguments; 28/28 planted violations caught |
| Type coverage | `composer psalm` | Psalm error level 1: 0 errors; 99.5% of the code type-inferred |
| Security | `composer security` | `composer audit` clean, secret scan clean, fail-closed group green |

§24: threat model in `docs/security/SECURITY.md`; ASVS 5.0.0 Level 1 assessment
(70 requirements: 14 applicable and met, 56 not applicable; IDs checked against
OWASP's CSV) in `docs/security/ASVS-5.0-L1-assessment.md`;
`composer.lock` committed; `composer sbom` writes a CycloneDX SBOM (5 runtime
components). Releases are signed tags.

Behaviour verified by execution: real `posix_kill` signals (a child ends with
status 143 on the `SIG_DFL` path); colour detection and the password prompt on
a real pseudo-terminal; completion in real bash, zsh and fish; process-level
stdout/stderr separation.

Windows: the CI workflow runs the test suite there too. The password prompt and
completion checks above need Linux, and are skipped on Windows.

## §16 File Inventory (97 files)

| Directory | Files |
|---|---|
| Attribute | Argument, AsCommand, MapInput, Option |
| Contract | Command, CommandContext, CommandLoader, CommandMiddleware, Input, InputDefinition, Output, OutputFormatter, Signalable |
| Core | Application, CommandRegistry, ConcreteCommandContext, ConcreteInputDefinition, FailureLine, MiddlewarePipeline |
| Core\Command | CompletionCommand, HelpCommand, ListCommand |
| Core\Formatter | AnsiFormatter, ProgressBar, TableFormatter |
| Core\Input | ArgvInput, ArrayInput, InputMapper |
| Core\Loader | AttributeCommandLoader, ExplicitCommandLoader |
| Core\Middleware | EventMiddleware, LoggingMiddleware, ObservabilityMiddleware, SignalFallback, SignalMiddleware, Telemetry, TimingMiddleware |
| Core\Output | BufferedOutput, ConsoleOutput, DiagnosticOutput, NullOutput, StreamOutput |
| Core\Prompt | InterruptibleRead, PromptResult, Prompter |
| Enum | DiagnosticFormat, ExitCode, ExitCodePolicy, OutputFormat, Severity, Shell, Signal, Verbosity |
| Event | CommandFailed, CommandFinished, CommandStarted |
| Exception | CommandExecutionException, CommandLoaderException, CommandNotFoundException, ConsoleCode, ConsoleException, HiddenInputUnavailableException, InvalidAnswerException, InvalidArgumentDefinitionException, InvalidArgumentException, InvalidArgumentValueException, InvalidCommandException, InvalidMapInputTargetException, InvalidOptionDefinitionException, InvalidOptionException, InvalidOptionValueException, InvalidProgressBarException, InvalidPromptException, InvalidSettingException, InvalidSourceLocationException, InvalidStreamException, InvalidTraceException, MissingArgumentException, OutputWriteException, UndefinedInputException, UnexpectedOperandException, UnknownArgumentException, UnknownOptionException, UnsupportedRequestException |
| Integration | ClassDiscoveryBridge, ConfiguratorBridge, ConsoleNormalizer, Instrumentation, ObservabilityBridge |
| Provider | ConsoleConfigProvider (contract `Configuration\ConfigProvider`), ConsoleServiceProvider (contract `DI\ServiceProvider`) |
| ValueObject | ArgumentDescriptor, CommandDescriptor, CommandResult, CommandSpan, GlobalOptions, OptionDescriptor, SourceLocation, TraceId |

## §17 References

- KaririCode Specification V4.0 / ARFA 1.3 (§4 conformance levels, §5 type taxonomy, §12 required features, §17 prohibited antipatterns, §18 security)
- IEEE Std 1003.1-2017, XBD §12.2 Utility Syntax Guidelines
- GNU Coding Standards §4.8 (`--help`, `--version`)
- GNU C Library manual §24.4.2, Handlers That Terminate the Process
- sysexits.h(3head), BSD (4.0BSD): exit codes 64–78
- KaririCode Specification ADR-001, protocol-agnostic error model (decision 5: CLI)
- KaririCode Specification 4.8.1 §8.4 (one final class per failure), errata E-047, E-073 … E-076
- OpenTelemetry Semantic Conventions — CLI programs (status: Development)
- no-color.org; fish shell manual, "Quotes"; GitHub `@actions/toolkit` `core/command.ts`
- CWE-78 (OS command injection), CWE-150 (escape/control sequence neutralisation)
- Symfony Console 7.4 (`SignalRegistry`, `OutputFormatter`, `QuestionHelper`) — design reference

## §17 Telemetry correlation (4.5.0)

Logs go to a PSR-3 logger and lifecycle events (`CommandStarted`,
`CommandFinished`, `CommandFailed`) to a PSR-14 dispatcher. Each `run()`
creates a `TraceId` (W3C trace-id, `random_bytes()`), exposed as
`CommandContext::$traceId` and carried by every log record (`trace_id`), event
and span (E-021, ADR-013). Metrics and spans use `ObservabilityBridge` until
the ecosystem settles a metrics port. A span's `process.exit.code` is the
status the process returns, also when a Throwable crosses the middleware:
`ObservabilityMiddleware` takes the application's `ExitCodePolicy` (ADR-017).
