# KaririCode Console

[![CI](https://github.com/KaririCode-PHP/console/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/console/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/console)](https://packagist.org/packages/kariricode/console)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Terminal commands with typed readonly input, middleware, prompts, escaped output and shell completion.

Commands are interfaces, arguments follow POSIX, and a middleware pipeline wraps
every command; the runtime needs only two PSR interface packages and the
KaririCode contracts and failure classification.

## Contents

- [Overview](#overview)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Command-line grammar](#command-line-grammar)
- [Readonly input DTOs](#readonly-input-dtos)
- [Middleware](#middleware)
- [Container and configuration](#container-and-configuration)
- [Routing a command](#routing-a-command)
- [Telemetry](#telemetry)
- [Signals](#signals)
- [Prompts](#prompts)
- [Output and escaping](#output-and-escaping)
- [Shell completion](#shell-completion)
- [Testing commands](#testing-commands)
- [Limits](#limits)
- [Errors](#errors)
- [Upgrading from 5.x](#upgrading-from-5x)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

| Concern | Choice |
|---|---|
| Commands | Plain objects implementing a four-member `Command` interface — no base class |
| Identity | PHP 8.4 interface properties (`public string $name { get; }`), not accessors (ADR-009) |
| Parsing | POSIX utility syntax: grouped flags, `--`, `-`; unknown or surplus input is rejected |
| Testing | `ArrayInput` + `BufferedOutput` apply exactly the rules of `ArgvInput` + `ConsoleOutput` |
| Errors | One final class per failure, with a `CN` code (ADR-019); written to stderr; usage errors exit 2, failures exit 1, or the sysexits(3) code of the failure when you opt in (ADR-017) |
| Output safety | Untrusted text is escaped (markup, ESC/CR sequences); completion scripts are injection-tested |
| Telemetry | PSR-3 logs, PSR-14 events, a duration histogram and one span per command, correlated by a W3C trace id |
| Dependencies | Runtime: `php ^8.4`, `ext-mbstring`, `kariricode/contract`, `kariricode/exception`, `kariricode/router` (the console normalizer, ADR-018) and two PSR interface packages (`psr/log`, `psr/event-dispatcher`) |

Symfony Console 7.4 was the reference this design was checked against
(signals, formatter, prompts). This README makes no claims about other libraries.

## Requirements

Requires PHP 8.4 and `ext-mbstring`. Optional: `ext-pcntl` (signals),
`ext-posix` (re-raising declined signals), `ext-tokenizer` (`#[AsCommand]` discovery).

## Installation

```bash
composer require kariricode/console
```

## Usage

```php
use KaririCode\Console\Contract\{Command, Input, InputDefinition, Output};
use KaririCode\Console\Core\Formatter\AnsiFormatter;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\ValueObject\{ArgumentDescriptor, OptionDescriptor};

final class GreetCommand implements Command
{
    public string $name { get => 'greet'; }
    public string $description { get => 'Greet someone'; }

    public function configure(InputDefinition $definition): void
    {
        $definition->addArgument(new ArgumentDescriptor('name', 'Who to greet'));
        $definition->addOption(new OptionDescriptor('shout', 'Uppercase the greeting', shortcut: 's', acceptsValue: false));
    }

    public function execute(Input $input, Output $output): ExitCode
    {
        $greeting = 'Hello, ' . $input->getArgument('name') . '!';
        $greeting = $input->getOption('shout') ? strtoupper($greeting) : $greeting;

        // User input is untrusted: escape it before embedding it in markup.
        $output->writeln('<info>' . AnsiFormatter::escape($greeting) . '</info>');

        return ExitCode::Success;
    }
}
```

```php
// illustrative — a fragment of a larger file
#!/usr/bin/env php
<?php // bin/app

use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Output\ConsoleOutput;
use KaririCode\Console\Provider\ConsoleServiceProvider;

require __DIR__ . '/../vendor/autoload.php';

exit(ConsoleServiceProvider::buildApplication('My App', '1.0.0')
    ->add(new GreetCommand())
    ->dispatch(new ArgvInput(), new ConsoleOutput()));
```

```bash
$ bin/app greet Walmir -s
HELLO, WALMIR!
$ bin/app greet --help        # usage, arguments, options
$ bin/app list --format=json  # machine-readable, never mixed with errors
```

## Command-line grammar

```
app [global-flags] [command] [command-options/arguments]
```

| Global flag | Effect |
|---|---|
| `-h`, `--help` | Help for the command (or the application) |
| `-V`, `--version` | Prints `name version` |
| `-q`, `--quiet` / `-v`, `-vv`, `-vvv` | Verbosity; `-vvv` adds stack traces to errors |
| `-n`, `--no-interaction` | Prompts return their defaults |
| `--` | Ends option parsing: later tokens are operands, even `-v` |

Commands may not declare these names or shortcuts; a collision is reported
(CN_9021, exit 1) instead of silently losing the command's option.

| Exit status | Meaning |
|---|---|
| 0 | Success |
| 1 | Failure (unknown command, exception in the command, a definition or a registration the command got wrong) |
| 2 | Invalid usage (unknown option or argument, missing or surplus argument, invalid value) |

### Exit codes by failure (sysexits, opt-in)

A script that must tell "try again later" from "fix the input" can ask for
the sysexits(3) code of each failure. The code follows the failure's
kariricode/contract family, as the protocol-agnostic error model of the
KaririCode Specification
([Specification ADR-001](https://github.com/KaririCode-PHP/specification/blob/main/adr/ADR-001-protocol-agnostic-error-model.md))
maps it for the command line, and Console's ADR-017 decides the details:

```php
// illustrative — GreetCommand comes from the Usage example above
use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Output\ConsoleOutput;
use KaririCode\Console\Enum\ExitCodePolicy;
use KaririCode\Console\Provider\ConsoleServiceProvider;

exit(ConsoleServiceProvider::buildApplication('My App', '1.0.0', exitCodes: ExitCodePolicy::Sysexits)
    ->add(new GreetCommand())
    ->dispatch(new ArgvInput(), new ConsoleOutput()));
```

| Exit status | Failure |
|---|---|
| 64 | Usage error (unknown command or option, missing or surplus argument), or a `Protocol` failure |
| 65 | `Validation` |
| 66 | `NotFound` |
| 70 | `ContainerFailure`, or a Throwable with no family (a defect) |
| 75 | `Runtime`, `Conflict`, `ResourceExhausted`, `DeadlineExceeded`: try again later |
| 77 | `Unauthenticated`, `PermissionDenied` |
| 78 | `Configuration` |

With a container, set `console.sysexits` to `true`. Without the opt-in, the
statuses stay 0, 1 and 2. The message on stderr is the same under both
policies, and a command may return any of these codes itself
(`return ExitCode::TempFail;`).

## Readonly input DTOs

```php
// illustrative — $definition comes from your application or an earlier example
use KaririCode\Console\Attribute\{Argument, MapInput, Option};
use KaririCode\Console\Core\Input\InputMapper;

#[MapInput]
final readonly class DeployInput
{
    public function __construct(
        #[Argument] public string $environment,
        #[Option(acceptsValue: false)] public bool $force = false,
        #[Option(isArray: true)] public array $tag = [],
        #[Option] public int $retries = 3,
    ) {}
}

// configure():
InputMapper::registerInto(DeployInput::class, $definition);

// execute():
$deploy = InputMapper::map(DeployInput::class, $input);
```

Conversion is strict: `--retries=abc` or `--retries=1.5` is a usage error (exit 2),
never a silent default.

## Middleware

```php
// illustrative — $app comes from your application or an earlier example
use KaririCode\Console\Contract\{CommandContext, CommandMiddleware};
use KaririCode\Console\ValueObject\CommandResult;

final readonly class AuditMiddleware implements CommandMiddleware
{
    public function handle(CommandContext $context, callable $next): CommandResult
    {
        $result = $next($context);
        audit($context->commandName, $result->exitCode);

        return $result;
    }
}

$app->addMiddleware(new AuditMiddleware()); // first added = outermost
```

## Container and configuration

Console registers itself like any other KaririCode component, through the
providers of kariricode/contract (ADR-016):

```php
// illustrative — $builder comes from your application or an earlier example
use KaririCode\Console\Core\Application;
use KaririCode\Console\Integration\ConfiguratorBridge;
use KaririCode\Console\Provider\{ConsoleConfigProvider, ConsoleServiceProvider};

$builder->withProvider(new ConsoleConfigProvider());   // key 'console': name, version, scan_paths, debug, sysexits

$container->register(new ConsoleServiceProvider(
    configurator: new ConfiguratorBridge(static fn (): array => $config->get('console')),
));

$app = $container->get(Application::class);            // built once, on first use
```

A setting that is absent or null reads as its default. One of another type
fails with CN_9031, which names the setting. Read without the provider, a
boolean may also be a word such as `"true"` or `"off"`; with
`ConsoleConfigProvider`, the schema accepts only a bool, so cast an
environment variable in the configuration (`bool:`).

`register()` only binds; the configuration is read and the command
directories are scanned when the container first builds the application.

kariricode/framework 6.1 boots `ConsoleServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Routing a command

`ConsoleNormalizer` gives a command run the protocol-neutral shape of
kariricode/router, so the console is one more protocol of ARFA 1.3 §7 next
to HTTP, gRPC, GraphQL, WebSocket and SSE: the method is `RUN` and the path
is the command name ([ADR-018](docs/adr/ADR-018-the-console-normalizer.md)).

```php
// illustrative — $context is the CommandContext a middleware receives
use KaririCode\Console\Integration\ConsoleNormalizer;

$normalized = (new ConsoleNormalizer())->normalize($context);

// $normalized->method === 'RUN', $normalized->uri === '/cache:clear',
// $normalized->original === $context
```

A route for `[ConsoleNormalizer::METHOD]` and `/cache:clear` then reaches
the same handler from the command line as from any other protocol. Another
object than a `CommandContext` fails with `UnsupportedRequestException` (CN_9008).

## Telemetry

```php
// illustrative — $psrLogger comes from your application or an earlier example
use KaririCode\Console\Integration\{Instrumentation, ObservabilityBridge};
use KaririCode\Console\Provider\ConsoleServiceProvider;

$app = (new ConsoleServiceProvider(instrumentation: new Instrumentation(
    logger: $psrLogger,              // PSR-3
    events: $psr14Dispatcher,        // PSR-14: CommandStarted, CommandFinished, CommandFailed
    observability: new ObservabilityBridge(
        histogram: $meter->record(...),     // ('console.command.duration', seconds, attributes)
        spanExporter: $tracer->export(...), // CommandSpan
    ),
)))->build();
```

Every log record, event and span of a run carries the same W3C trace id
(`TraceId`), so they correlate. Spans follow the OTel CLI conventions;
command arguments are never collected (PII). See ADR-010 and ADR-013.

## Signals

```php
// illustrative — a fragment that needs the surrounding application
use KaririCode\Console\Contract\Command;
use KaririCode\Console\Contract\Signalable;
use KaririCode\Console\Enum\Signal;

final class WorkerCommand implements Command, Signalable
{
    public array $subscribedSignals { get => [Signal::Terminate, Signal::Interrupt]; }
    private bool $stopping = false;

    public function handleSignal(Signal $signal): bool
    {
        $this->stopping = true;

        return true; // handled: finish the current job, then exit
    }
    // … while (!$this->stopping) { process(); }
}
```

Returning `false` gives the signal its previous treatment: the earlier PHP
handler runs, or with the default disposition the process ends by the signal.

## Prompts

```php
// illustrative — $input comes from your application or an earlier example
use KaririCode\Console\Core\Prompt\Prompter;

$prompt = new Prompter($input, $output);

$name   = $prompt->text('Project name', default: 'app')->value;
$db     = $prompt->select('Database', ['MySQL', 'PostgreSQL', 'SQLite']);
$extras = $prompt->multiselect('Extras', ['Redis', 'Queue', 'Mail'], defaults: [0]);
$secret = $prompt->password('API token')->value;
```

With `-n` (or `ArrayInput` in tests) every prompt returns its default without
reading. Invalid choices are re-asked (three attempts, then
`InvalidAnswerException`, CN_9012); a password is refused
(`HiddenInputUnavailableException`, CN_9027) rather than echoed when the
terminal cannot hide input — which includes Windows consoles (no `stty`):
there, pipe the secret or read it from the environment.

## Output and escaping

- Markup: `<info>`, `<comment>`, `<question>`, `<e>`, `<b>`, `<u>`; other `<…>` is literal text.
- `AnsiFormatter::escape($untrusted)` before embedding user data in markup.
- Colour follows [NO_COLOR](https://no-color.org), `TERM=dumb` and TTY detection.
- `$output->errorOutput` is stderr under `ConsoleOutput`.

## Shell completion

```bash
bin/app completion bash --program app > /etc/bash_completion.d/app
bin/app completion zsh  --program app > ~/.zsh/completions/_app
bin/app completion fish --program app > ~/.config/fish/completions/app.fish
```

The test suite runs the real completion machinery of each shell (bash readline
in a pseudo-terminal, zsh `compinit`, fish `complete -C`), including names with
colons such as `cache:warm`, and sources every script with hostile descriptions
to prove nothing embedded executes.

## Testing commands

```php
// illustrative — $app comes from your application or an earlier example
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Output\BufferedOutput;

$output = new BufferedOutput();
$result = $app->run('greet', new ArrayInput(['name' => 'Walmir'], ['shout' => true]), $output);

self::assertTrue($result->isSuccess());
self::assertSame("HELLO, WALMIR!\n", $output->buffer);
```

## Limits

- `spin()` runs synchronously: there is no background thread, so the spinner advances only between steps of the work ([ADR-007](docs/adr/ADR-007-interactive-prompts.md)).
- Signal handling needs ext-pcntl: without it `Signal::isSupported()` is false and commands receive no signals (Windows, some shared hosts and images) ([ADR-008](docs/adr/ADR-008-signal-handling-middleware.md)).
- Mapped input DTOs are readonly: no field changes after `map()` returns ([ADR-004](docs/adr/ADR-004-inputmapper-readonly-dto.md)).

## Errors

Codes come from block 9000–9099, which `CODE-BLOCKS.md` of
`kariricode/exception` registers for kariricode/console under the prefix CN.
`$e->errorCode` is the `ConsoleCode` case and `getCode()` its integer.
Messages start with `[CN_90xx]` and state the rule that failed; they name an
argument, an option or a command only when the definition or the registry
holds it. What the operator typed that the command does not define, and
every value, are typed data on the failure (`$commandName`, `$option`,
`$argumentName`, `$operand`, …), never text of the message, which also
reaches the log (Specification E-047). The error output shows that word
before the message, as a JSON string:

```text
$ app greet Ana --lod
"--lod": [CN_9011] The command defines no option of that name.
```

Every failure is one final class, whose private constructor fixes its code,
on the kariricode/exception base of its family, and each named constructor
states one rule. Every exception implements `ConsoleException`;
`InvalidArgumentException` and `InvalidOptionException` take the operator's
usage errors, which exit 2, or 64 under sysexits. What the command's code
got wrong is `Configuration`, which exits 1, or 78
([ADR-019](docs/adr/ADR-019-one-class-per-failure.md)).

| Code | Class | Named constructors | Family |
|---|---|---|---|
| CN_9001 | `CommandNotFoundException` | `notRegistered()` | `NotFound` |
| CN_9002 | `CommandExecutionException` | `threw()` | `Runtime` |
| CN_9003 | `InvalidArgumentValueException` (`InvalidArgumentException`) | `notAnInteger()`, `notANumber()`, `notYesOrNo()`, `notASingleValue()` | `Validation` |
| CN_9004 | `InvalidOptionValueException` (`InvalidOptionException`) | `takesNoValue()`, `valueMissing()`, `notAnInteger()`, `notANumber()`, `notYesOrNo()`, `notASingleValue()` | `Validation` |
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
| CN_9024 | `InvalidMapInputTargetException` | `classMissing()`, `notMarked()`, `noConstructor()` | `Configuration` |
| CN_9025 | `InvalidPromptException` | `noChoices()`, `defaultOutsideChoices()` | `Configuration` |
| CN_9026 | `InvalidStreamException` | `notAnOpenStream()` | `Configuration` |
| CN_9027 | `HiddenInputUnavailableException` | `noStty()` | `Configuration` |
| CN_9028 | `InvalidTraceException` | `malformedTraceId()`, `malformedSpanId()`, `spanEndsBeforeStart()` | `Configuration` |
| CN_9029 | `InvalidSourceLocationException` | `lineBelowOne()`, `columnWithoutLine()`, `columnBelowOne()` | `Configuration` |
| CN_9030 | `InvalidProgressBarException` | `negativeTotal()`, `widthBelowOne()` | `Configuration` |
| CN_9031 | `InvalidSettingException` | `notAString()`, `notABoolean()`, `notAListOfPaths()` | `Configuration` |

## Upgrading from 5.x

6.0.0 gives each failure its own final class and code, and no message repeats
what the operator typed or a value; `catch` of `ConsoleException`,
`InvalidArgumentException` and `InvalidOptionException` keeps working, as
interfaces ([ADR-019](docs/adr/ADR-019-one-class-per-failure.md)). The
static factories of `ConsoleException` are gone:

| 5.x | 6.0 |
|---|---|
| `ConsoleException::commandNotFound($name)` | `CommandNotFoundException::notRegistered($commandName)` |
| `ConsoleException::executionFailed($name, $reason, $previous)` | `CommandExecutionException::threw($commandName, $previous)` for an exception the command did not catch; `InvalidCommandException::classMissing()`, `notACommand()` for its class; the 3 named constructors of `InvalidMapInputTargetException` for `InputMapper`; `HiddenInputUnavailableException::noStty()` for `password()` |
| `ConsoleException::invalidArgument($name, $reason)` | the command line: `UnexpectedOperandException::beyondTheArguments()`, `UnknownArgumentException::notDefined()`, the 4 named constructors of `InvalidArgumentValueException`; the command's code: the 6 of `InvalidArgumentDefinitionException`, `UndefinedInputException::argumentNotDefined()`, `InvalidPromptException::noChoices()`, `defaultOutsideChoices()`; a prompt: `InvalidAnswerException::notYesOrNo()`, `notAnInteger()`, `noValidChoice()` |
| `ConsoleException::invalidOption($name, $reason)` | the command line: `UnknownOptionException::notDefined()`, `notAShortcut()`, the 6 named constructors of `InvalidOptionValueException`; the command's code: the 7 of `InvalidOptionDefinitionException`, `UndefinedInputException::optionNotDefined()` |
| `ConsoleException::missingRequiredArgument($name)` | `MissingArgumentException::notGiven($argumentName)` |
| `ConsoleException::loaderFailure($path, $reason)` | `CommandLoaderException::directoryMissing($path)` |
| `ConsoleException::outputWriteFailure($reason)` | `OutputWriteException::cannotOpen($stream)`, `writeFailed()`; `InvalidStreamException::notAnOpenStream()` for a value that is not a stream |
| `ConsoleException::unsupportedRequest($type)` | `UnsupportedRequestException::notACommandContext($type)`, now `Configuration` |
| `\InvalidArgumentException` from `CommandDescriptor`, `CommandRegistry`, `Prompter`, `CommandSpan`, `TraceId`, `SourceLocation` and `ProgressBar` | `InvalidCommandException`, `InvalidStreamException`, `InvalidTraceException`, `InvalidSourceLocationException`, `InvalidProgressBarException`; a `catch (\InvalidArgumentException)` still takes them |

Exit statuses follow the families: a definition or a registration the
command got wrong exits 1, or 78 under sysexits, where 5.x answered a
definition with 2 or 64; an invalid answer to a prompt exits 1, or 65,
instead of 2 or 64. The messages of the error output change: each starts
with its code, and the word the command does not define comes first.

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record, measured on the CI run of the revision, is [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md); the records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |

## Compatibility

The 95 public types tagged `@api` are covered: within 7.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.6 §32.3). Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The Specification 4.8.1 §29 gate, by command (`composer check` runs all but mutation
testing, which needs PCOV or Xdebug). The tools come from
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), pinned in
`devkit.php`, and run this repository's configs (ADR-015). The admitted 1.14.0 toolchain embeds Specification 4.10.1 and replaces the abandoned cognitive-complexity dependency with the first-party E-099 rule, at the same ceiling. The historic quality record above remains unchanged; migration alone does not establish new admission:

```bash
# Follow the admitted DevKit 1.14.0 release verification procedure:
# https://github.com/KaririCode-PHP/devkit/releases/tag/v1.14.0
# Verify its signed tag, release provenance, SHA-256 and attestation before installation.
kcode --version
composer install && kcode init                                   # runtime, then the toolchain
composer check && composer mutation
```

| Command | Result |
|---|---|
| `composer cs-check` | PER Coding Style clean |
| `composer phpstan` | level max, 0 errors (cognitive complexity ≤ 15) |
| `composer psalm` | error level 1, 0 errors |
| `composer complexity` | within the §13 budgets |
| `composer test` | 360 tests, 790 assertions, 0 failures |
| `composer mutation` | covered MSI 81% |
| `composer security` | audit of the runtime and the toolchain, secret scan and fail-closed tests clean |

Security scope and threat model: [SECURITY.md](docs/security/SECURITY.md).

## Documentation

| Document | Topic |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-console-architecture.md) | Architecture, grammar, conformance, verification |
| [ADR-001](docs/adr/ADR-001-command-discovery-strategy.md) | Command discovery |
| [ADR-002](docs/adr/ADR-002-exitcode-pure-enum.md) | `ExitCode` pure enum |
| [ADR-003](docs/adr/ADR-003-error-code-allocation.md) | Error codes 9000–9099 (CN) |
| [ADR-004](docs/adr/ADR-004-inputmapper-readonly-dto.md) | Readonly input DTOs |
| [ADR-005](docs/adr/ADR-005-middleware-pipeline.md) | Middleware pipeline |
| [ADR-006](docs/adr/ADR-006-diagnostic-output.md) | Diagnostic output |
| [ADR-007](docs/adr/ADR-007-interactive-prompts.md) | Interactive prompts |
| [ADR-008](docs/adr/ADR-008-signal-handling-middleware.md) | Signal handling |
| [ADR-009](docs/adr/ADR-009-interface-properties-over-accessors.md) | Interface properties over accessors |
| [ADR-010](docs/adr/ADR-010-telemetry-instrumentation.md) | Telemetry (ARFA P5) |
| [ADR-011](docs/adr/ADR-011-output-encoding-and-escaping.md) | Output encoding and escaping |
| [ADR-012](docs/adr/ADR-012-quality-gate-tooling.md) | Quality gate tooling (§29) |
| [ADR-013](docs/adr/ADR-013-psr-telemetry-and-correlation.md) | PSR-3/PSR-14 telemetry and trace correlation |
| [ADR-014](docs/adr/ADR-014-contract-exception-families.md) | Exceptions on the contract families |
| [ADR-015](docs/adr/ADR-015-toolchain-through-kcode.md) | Toolchain through KaririCode Devkit |
| [ADR-016](docs/adr/ADR-016-contract-di-and-config-providers.md) | Contract DI and configuration providers |
| [ADR-017](docs/adr/ADR-017-exit-codes-by-failure-family.md) | Exit codes by failure family (sysexits, opt-in) |
| [ADR-018](docs/adr/ADR-018-the-console-normalizer.md) | The console normalizer, and kariricode/router as a dependency |
| [ADR-019](docs/adr/ADR-019-one-class-per-failure.md) | One class per failure |
| [CHANGELOG](CHANGELOG.md) | Release history |

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/console/issues); pull requests
must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
