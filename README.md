# KaririCode Console

[![CI](https://github.com/KaririCode-PHP/console/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/console/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/console)](https://packagist.org/packages/kariricode/console)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%201-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Terminal commands with typed readonly input, middleware, prompts, escaped output and shell completion.

Maintenance scripts start small and then need arguments, options, help, clear
errors, exit codes that a shell can test, and a way to be tested themselves.
This library gives a PHP application those parts. Use it to write the
administration commands of an application, import and report jobs that cron
starts, a worker that stops cleanly, a setup assistant that asks questions, or
a tool that annotates a pull request in GitHub Actions.

It works in any PHP 8.4 project, without a framework or a running service, and
needs no container.

## Contents

- [Overview](#overview)
- [Features](#features)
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

A command is an object that implements the `Command` interface: a name, a
description, the input it accepts and the work it does. There is no base class
to extend. The application reads the command line, checks it against what the
command declared, runs the command through the middleware and turns the result,
or the exception, into an exit code. Results go to stdout and errors to stderr.

| You want to | Use | See |
|---|---|---|
| add an administration command to an application | `Command` | [Usage](#usage) |
| receive typed values instead of strings | a `#[MapInput]` class | [Readonly input DTOs](#readonly-input-dtos) |
| let cron or a script decide what to do after a failure | exit codes, or the sysexits policy | [Exit codes](#exit-codes-by-failure-sysexits-opt-in) |
| finish the current job when a deploy stops the worker | `Signalable` | [Signals](#signals) |
| ask for a name, a choice or a password | `Prompter` | [Prompts](#prompts) |
| print a table, a progress bar, or findings that GitHub Actions shows on a pull request | `TableFormatter`, `ProgressBar`, `DiagnosticOutput` | [Tables, progress and diagnostics](#tables-progress-and-diagnostics) |
| know which commands ran, for how long and with which result | logs, events and spans | [Telemetry](#telemetry) |
| test a command without starting a process | `ArrayInput`, `BufferedOutput` | [Testing commands](#testing-commands) |

**Boundaries.** The application writes the commands and creates their
dependencies; cron or systemd starts them. The library has no scheduler, no
background execution and no lock against two copies of one command. For queued
jobs, use [`kariricode/queue`](https://github.com/KaririCode-PHP/queue).

## Features

**Input**

- **Command-line syntax.** POSIX and GNU options: `-abc`, `--key=value`, `--`,
  repeated options and array arguments. Unknown options and extra words are
  refused. [Command-line grammar](#command-line-grammar)
- **Typed input.** A readonly class receives `int`, `float`, `bool`, `string` or
  `array` values; a value of another type is a usage error.
  [Readonly input DTOs](#readonly-input-dtos)
- **Prompts.** Text, hidden password, confirmation, single and multiple choice.
  With `-n` they return their defaults. [Prompts](#prompts)

**Commands**

- **Registration.** Add objects, map names to classes, scan directories for
  `#[AsCommand]`, or use `kariricode/class-discovery`. Aliases and hidden
  commands are supported. [Registering commands](#registering-commands)
- **Built-in commands.** `help`, `list` (table, JSON or plain text) and
  `completion`, for Bash, Zsh and Fish. [Shell completion](#shell-completion)
- **Middleware.** Code that runs around every command, for permissions, audit or
  transactions. [Middleware](#middleware)
- **Signals.** A command reacts to SIGINT, SIGTERM or SIGHUP; needs ext-pcntl.
  [Signals](#signals)
- **Exit codes.** 0, 1 and 2 by default, or a sysexits code for each kind of
  failure, so a script knows if it can try again.
  [Exit codes](#exit-codes-by-failure-sysexits-opt-in)

**Output**

- **Text.** Styles, five verbosity levels, separate error output, and colour
  that turns itself off in pipes and with `NO_COLOR`. Outputs for the terminal,
  any stream, memory, or nothing. [Output and escaping](#output-and-escaping)
- **Escaping.** One function makes untrusted text safe to print: it neutralizes
  markup and terminal control sequences. [Output and escaping](#output-and-escaping)
- **Tables, progress and diagnostics.** Aligned tables, a progress bar that also
  suits a log file, and findings with file and line as text, GitHub annotations
  or JSON. [Tables, progress and diagnostics](#tables-progress-and-diagnostics)

**Operating it**

- **Telemetry.** PSR-3 logs, PSR-14 events, one duration measurement and one
  span for each run, under one trace id. Each part is optional.
  [Telemetry](#telemetry)
- **Tests.** Run a command in the same process, with the same input rules as the
  command line, and read its output. [Testing commands](#testing-commands)

**Integrations**

- **Containers and configuration.** Providers for the containers and the
  configuration of `kariricode/contract`; `kariricode/framework` finds the
  service provider by itself. [Container and configuration](#container-and-configuration)
- **Router.** A command run can take the same route as an HTTP request, through
  `kariricode/router`. [Routing a command](#routing-a-command)

## Requirements

- PHP ^8.4 with `ext-mbstring`
- Installed by Composer: `kariricode/contract` ^2.14.1, `kariricode/exception`
  ^3.0, `kariricode/router` ^6.0, and the interfaces of `psr/log` ^3.0 and
  `psr/event-dispatcher` ^1.0
- Optional: `ext-pcntl` (signals), `ext-posix` (re-raising declined signals),
  `ext-tokenizer` (`#[AsCommand]` discovery)

## Installation

```bash
composer require kariricode/console
```

## Usage

Save this as `greet.php` beside `composer.json` and run `php greet.php`. It
declares a command, runs it in the same process and prints `HELLO, WALMIR!`.

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Console\Contract\{Command, Input, InputDefinition, Output};
use KaririCode\Console\Core\Formatter\AnsiFormatter;
use KaririCode\Console\Core\Input\ArrayInput;
use KaririCode\Console\Core\Output\BufferedOutput;
use KaririCode\Console\Enum\ExitCode;
use KaririCode\Console\Provider\ConsoleServiceProvider;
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

$app = ConsoleServiceProvider::buildApplication('My App', '1.0.0')->add(new GreetCommand());

$output = new BufferedOutput();
$result = $app->run('greet', new ArrayInput(['name' => 'Walmir'], ['shout' => true]), $output);

echo $output->buffer;
assert($result->isSuccess() && $output->buffer === "HELLO, WALMIR!\n");
```

To make it a program, put the class where Composer loads it and create `bin/app`,
an executable file whose first line is `#!/usr/bin/env php`, followed by:

```php
// illustrative — GreetCommand comes from the example above, and the command line from the shell
require __DIR__ . '/../vendor/autoload.php';

use KaririCode\Console\Core\Input\ArgvInput;
use KaririCode\Console\Core\Output\ConsoleOutput;
use KaririCode\Console\Provider\ConsoleServiceProvider;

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

### Registering commands

`add()` takes an object, so the command may have any constructor. The loaders
take classes and create each one with `new` and no arguments, when it runs or
when its help is asked for:

```php
// illustrative — GreetCommand comes from the example above; src/Command is a directory of your application
use KaririCode\Console\Core\Loader\{AttributeCommandLoader, ExplicitCommandLoader};
use KaririCode\Console\Provider\ConsoleServiceProvider;

$app = ConsoleServiceProvider::buildApplication('My App', '1.0.0');
$app->registry->addLoader(new ExplicitCommandLoader(['greet' => GreetCommand::class]));
$app->registry->addLoader(new AttributeCommandLoader([__DIR__ . '/../src/Command']));  // classes with #[AsCommand]
```

For a class with dependencies that is created only when needed, register a
`CommandDescriptor` with a `factory`. Why discovery works this way:
[ADR-001](docs/adr/ADR-001-command-discovery-strategy.md).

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

An option value that begins with `-` belongs in the same word as the option:
`--offset=-5` or `-o-5`. After a space it is refused (CN_9004, exit 2).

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

The package itself does not act on `debug`: read it with
`ConfiguratorBridge::isDebug()` in your own code.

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

What a logger, a listener or a callback throws does not change the result of the
command: its exit code or its exception stays, and stderr gets one line, such as
`Telemetry failed: RuntimeException: Disk full`. A listener can therefore not stop
a command; [middleware](#middleware) that returns without calling `$next` can.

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

At a prompt the command sees Ctrl+C and SIGTERM at once. The prompt then ends as
at the end of the input, with its default, but `confirm()` answers no. When the
signal ends the process, a password prompt first turns the echo of the terminal on
again.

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

### Tables, progress and diagnostics

```php
use KaririCode\Console\Core\Formatter\{ProgressBar, TableFormatter};
use KaririCode\Console\Core\Output\{BufferedOutput, DiagnosticOutput};
use KaririCode\Console\Enum\{DiagnosticFormat, Severity};
use KaririCode\Console\ValueObject\SourceLocation;

$output = new BufferedOutput();   // in a command, the Output it receives

(new TableFormatter($output))->setHeaders(['Order', 'Total'])->addRow(['A-17', '42.00'])->render();

$bar = new ProgressBar($output, total: 2);
$bar->start();
$bar->advance();
$bar->finish();                   // redraws one line on a terminal, prints a line every 10% elsewhere

$report = new DiagnosticOutput($output, DiagnosticFormat::GitHub);   // or Human, or Json
$report->diagnostic(Severity::Error, 'Unknown key', new SourceLocation('config/app.php', 12));
$report->flushDiagnostics();      // Json writes its findings here, as one document

assert(str_contains($output->buffer, '| A-17  | 42.00 |'));
assert(str_contains($output->buffer, '100% 2/2'));
assert(str_contains($output->buffer, '::error file=config/app.php,line=12::Unknown key'));
```

The three formats of a diagnostic:
[ADR-006](docs/adr/ADR-006-diagnostic-output.md).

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

- `spin()` shows no animation: it prints the label, runs the work and prints a check mark ([ADR-007](docs/adr/ADR-007-interactive-prompts.md)).
- Prompts do not detect that nobody is there. Without `-n`, a prompt under cron reads whatever stdin holds, and at its end returns the default, which for `confirm()` is yes unless you pass another. Run scheduled commands with `-n`, and give a dangerous question `default: false` ([ADR-007](docs/adr/ADR-007-interactive-prompts.md)).
- A command found by a loader is created without constructor arguments; use `add()` or a descriptor with a factory for one that has dependencies. It then stays also when a loader finds its class, but another class that a loader finds under the same name takes its place at the first lookup ([ADR-001](docs/adr/ADR-001-command-discovery-strategy.md)).
- Middleware, and so the telemetry, starts after the command line is accepted: an unknown command or an invalid option is reported on stderr and by the exit code, but leaves no log, event or span ([ADR-005](docs/adr/ADR-005-middleware-pipeline.md)).
- The message of an exception that a command does not catch is printed on stderr and given to the logger as it is, and that of a logger, a listener or a telemetry callback that fails is printed on stderr; keep passwords and connection strings out of them ([security notes](docs/security/SECURITY.md#threat-model)).
- Signal handling needs ext-pcntl: without it `Signal::isSupported()` is false and commands receive no signals (Windows, some shared hosts and images) ([ADR-008](docs/adr/ADR-008-signal-handling-middleware.md)).
- Mapped input DTOs are readonly: no field changes after `map()` returns ([ADR-004](docs/adr/ADR-004-inputmapper-readonly-dto.md)).
- The DTO mapper fills parameters of the types `string`, `int`, `float`, `int|float`, `bool` and `array`, those that also take `null`, and unions with `string`, which get text. It refuses a parameter of an enum or another class, and a variadic one, with CN_9024 ([ADR-004](docs/adr/ADR-004-inputmapper-readonly-dto.md)).
- A signal ends the wait of a prompt, not a read of your own: `fgets(STDIN)` in a command goes on, and its handler runs after the line. Use `Prompter`, or wait with `stream_select()` ([ADR-008](docs/adr/ADR-008-signal-handling-middleware.md)).
- `AnsiFormatter::escape()` keeps tabs, line breaks and bidirectional characters: a table cell and a diagnostic show a line break as `^J`, but take line breaks out of text from outside before it goes into another message of one line. Its result is for a message to an `Output`: in any other place, and in an `OutputFormatter` of your own that does not remove it, a DEL character follows a backslash at the end of the text ([ADR-011](docs/adr/ADR-011-output-encoding-and-escaping.md)).
- An output waits for a reader that is slower than the command, also on a non-blocking stream, as `echo` does: a reader that never reads holds the command ([SPEC-001 §6.2](docs/spec/SPEC-001-console-architecture.md#62-implementations)).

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

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

The records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 1 |

## Compatibility

The public types tagged `@api` are covered: within 7.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.11.0 §32.3). Message texts, performance and cache or serialized formats are not part of the promise.

7.1.0 makes two exceptions, to correct wrong results:

- A name or an id that ends in a line feed is refused, like one with any other character that is not allowed: the name or an alias of a command (`InvalidCommandException`, CN_9022), the name of an argument (`InvalidArgumentDefinitionException`, CN_9020), the name or the shortcut of an option (`InvalidOptionDefinitionException`, CN_9021), a trace id or a span id (`InvalidTraceException`, CN_9028), and the value of `completion --program` (exit code 2, or 64 under sysexits). 7.0.0 accepted it, and a completion script with such a name came out broken. Trim a name or an id that you read from a file ([ADR-011](docs/adr/ADR-011-output-encoding-and-escaping.md)).
- A message that the output takes only in part is written to its end, or the write fails with `OutputWriteException` (CN_9007) and the command ends with exit code 1, or 75 under sysexits. 7.0.0 lost the rest, and the command could end with 0. A stream filter or a stream wrapper of your own has to report how many bytes it took: if it does not, the write fails ([ADR-020](docs/adr/ADR-020-a-message-is-written-whole.md)).

They did not wait for 8.0, because until then a script or a scheduler could take a broken completion script or an incomplete report as a good one.

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`), which installs the versions that `devkit.php` pins and runs this
repository's configs
([ADR-015](docs/adr/ADR-015-toolchain-through-kcode.md)). Install once the
`kcode` release that [ci.yml](.github/workflows/ci.yml) pins by version and
SHA-256, then:

```bash
composer install && kcode init       # runtime, then the toolchain
composer check && composer mutation  # mutation needs PCOV or Xdebug
```

| Command | Checks |
|---|---|
| `composer cs-check` | PER Coding Style |
| `composer phpstan` | PHPStan at level max, cognitive complexity ≤ 15 |
| `composer psalm` | Psalm at error level 1 |
| `composer complexity` | the §13 budgets |
| `composer test` | every test suite |
| `composer mutation` | MSI and covered MSI of at least 80% |
| `composer security` | audit of the runtime and the toolchain, secret scan and fail-closed tests |

The values each gate measured are in the [quality records](docs/quality).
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
| [ADR-020](docs/adr/ADR-020-a-message-is-written-whole.md) | A message is written whole, or the write fails |
| [CHANGELOG](CHANGELOG.md) | Release history |

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/console/issues); pull requests
must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
