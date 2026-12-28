# Security — KaririCode\Console

Specification 4.11.0 §22 (ASVS alignment) and §24 (Security Conformance Gate).
Declared in `composer.json`: `extra.kariricode.asvs = { version: "5.0", level: 1 }`.

## Threat model

Console runs inside the operator's own process. It reads `argv`, standard
input (prompts), environment variables (`NO_COLOR`, `TERM`), configuration
closures and command classes from configured discovery paths. It writes to a
terminal (stdout/stderr), to shell scripts the operator will `source`, to CI
logs and to telemetry closures.

| # | Threat | Control | Evidence (tests) |
|---|---|---|---|
| T1 | Command injection through generated completion scripts (CWE-78) | Identifiers allow-listed (program, command and option names); free text quoted per shell and collapsed to one line | `CompletionScriptsTest` (canary sourced in bash, zsh, fish), `BuiltinCommandsTest`, `CompletionBehaviourTest` |
| T2 | Terminal escape injection via echoed input (CWE-150) | `AnsiFormatter::escape()` on every untrusted string: `<` escaped, control characters shown as text (`^[`) or as U+FFFD, invalid UTF-8 scrubbed; tabs, line feeds and bidirectional characters stay | `AnsiFormatterTest`, `ApplicationGrammarTest`, `DiagnosticOutputTest` |
| T3 | CI workflow-command injection through diagnostics | GitHub mode percent-encodes data and properties (`@actions/toolkit` rules) | `DiagnosticOutputTest` |
| T4 | Secret disclosure or alteration at a password prompt | Echo disabled with `stty`, before the prompt appears and only on a TTY, and restored when the read ends or throws (`finally`), not when a signal ends the process; **fails closed** when a TTY cannot hide input; the secret is used exactly as typed (ASVS V6.2.8) | `PasswordPromptTest` (real pseudo-terminal), `PrompterTest` |
| T5 | Loading unintended code through discovery | Only autoloadable classes with `#[AsCommand]` that implement `Command`, under configured paths, become commands; the loader never `include`s a file, but the autoloader runs the file of a class that it knows, also when the class is no command: configure only directories whose code you trust | `AttributeCommandLoaderTest`, `LoaderInstantiationTest` |
| T6 | Personal data in telemetry (A09) | `process.command_args` never collected; logs carry command name, trace id, exit code, duration and the failure's message, which states its rule and never repeats what the operator typed or a value (E-047, ADR-019) | `TelemetryMiddlewareTest`, `LoggingMiddlewareTest`, `ProviderWiringTest`, `NamedConstructorsTest` |
| T7 | A process that cannot be stopped (availability) | Asynchronous signal delivery; declined signals get their previous disposition. A command that handles signals and waits at a prompt sees one only after a line is entered | `SignalMiddlewareTest` (real `posix_kill`) |
| T8 | Supply chain (A03) | Runtime dependencies limited to `kariricode/contract`, `kariricode/exception`, `kariricode/router` and two PSR interface packages; CI actions pinned by commit SHA; checklist below | `SpecConformanceTest`, `composer security` |

**Residual risk.** Console's own failures never repeat what the operator
typed or a value; stderr shows the word of the command line a usage error
rejects, escaped. An exception a command does not catch keeps its own
message: it reaches stderr, and the PSR-3 logger as the `exception` of
`console.command.error`. The message of a logger, a listener or a telemetry
callback that throws reaches stderr, escaped. If one of these messages holds a
secret (e.g. a DSN), the host must redact it (§23.7 redaction processor).

## ASVS 5.0 — Level 1 scope

ASVS verifies applications; for this library the applicable area is output
encoding and injection prevention (ASVS chapter 1, *Encoding and
Sanitization*, including the 1.2.x injection-prevention requirements, which
Specification 4.11.0 maps explicitly), plus input validation at the CLI boundary and
security-relevant logging. Authentication, sessions, access control,
cryptography, web front-end and API chapters do not apply: Console has no such
surface.

The requirement-by-requirement mapping is in
[ASVS-5.0-L1-assessment.md](ASVS-5.0-L1-assessment.md): all 70 Level 1
requirements of ASVS 5.0.0, 14 applicable (met, with evidence) and 56 not
applicable, each ID checked against OWASP's official CSV.

## Fail-closed suite

`kcode test --group=fail-closed` runs the tests that inject hostile input or a
fault into a control of the table above and expect a refusal or neutralised
output. `composer security` runs it after `composer audit`, `kcode secret:scan`
and the PHPUnit group `security`.

## Supply-chain checklist (§24)

| Item | Status |
|---|---|
| `composer.lock` committed | Yes |
| SBOM | `composer sbom` writes `sbom.cdx.json` (CycloneDX 1.5): 5 runtime components (`kariricode/contract`, `kariricode/exception`, `kariricode/router`, `psr/event-dispatcher`, `psr/log`) |
| Dependencies pinned | Locked in `composer.lock`; CI actions pinned by full commit SHA |
| Release signed | Releases are signed tags (`git tag -s`); check one with `git tag -v` |
| Secret scanning | `kcode secret:scan` — clean |

## Reporting

As the [security policy](../../SECURITY.md#reporting-a-vulnerability) says.
