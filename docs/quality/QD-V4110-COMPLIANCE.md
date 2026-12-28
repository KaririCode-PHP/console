# QD-V4110-COMPLIANCE: kariricode/console

Quality record of version 7.1.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`0c83d23ab`](https://github.com/KaririCode-PHP/console/commit/0c83d23aba861ead6073d8c5f574593f50bf98fb),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 155 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 375 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 97 files, 0 findings, 0 accepted | pass |
| Instruction counts | `kcode perf:cachegrind` | required on the request path or with a stated performance number (§13.4) | none declared: the README states no performance number, and a process runs one command, from a terminal or a scheduler, not one for each request (E-078) | not applicable |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 579 tests, 1,703 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 97.59% (1,536 of 1,574), domain 97.43% (1,139 of 1,169); branches: 93.89% (1,290 of 1,374), domain 94.41% (963 of 1,020); counted on a copy of `src/` in which the 74 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 88%, 2,110 mutants, 237 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 37 tests, 189 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 42 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 99 run, 11 illustrative | pass |

## Reproduction

[CI run 52408136122](https://github.com/KaririCode-PHP/console/actions/runs/52408136122) ran every check above except coverage,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`1500dc1fedf430c74020de3ade0257b54b59e6a3`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review compared the documents with the code, and its corrections are in. This review read every later change of the README, SECURITY.md, SPEC-001, ADR-013, the ASVS assessment, CONTRIBUTING.md and the 7.1.0 changelog section against the code, and ran the statements on exit codes, options, the DTO mapper, escaped text, waiting for a slow reader, the password prompt and command discovery. Its text corrections say more plainly what a user notices after the upgrade, and what to do about a password in a recorded session. |
| G3: a manual review for P0 issues | Accepted, no P0 | No critical defect. The five defects of behaviour that the earlier review found were reproduced with 7.0.0 and are gone at this commit: the exit code without an error output, writes that are cut short, a given command that a loader replaced, telemetry that decided the result, and a backslash at the end of an escaped text. The later changes were tried on pipes, sockets, a pseudo-terminal and a temporary stream that cannot grow: a slow reader gets the whole output, Ctrl+C ends the wait, a stream that takes nothing fails with CN_9007, and a password sent as soon as the prompt appears was visible in 25 of 25 runs of 7.0.0 and in none of 25 now. A run without telemetry costs the same number of instructions as in 7.0.0; with a logger, events, histogram and span it takes 2 to 3 microseconds more, and no memory is kept between runs. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 1 agree in composer.json, README, SPEC-001 and SECURITY.md. Every test that the threat model and the ASVS assessment name exists, and the rows on shell code, the password prompt, input validation, remediation deadlines, runtime components and exposed data agree with the code; the row on command discovery is made exact. |

The decision covers the commits after that revision as well: they add 6 corrections of documents in the reviewer's own words and this record,
and change nothing else.

Since 7.1.0 a command waits, without a limit, for the reader of a non-blocking output that is full, as echo does and as a blocking output always did; 7.0.0 lost the text and went on. A stream filter that does not report its bytes repeats its text there without an end; the changelog says so, and the point is in the follow-up issue. Not covered: Windows, zsh and fish in a real shell session, and the full test suites, the static analysis of the whole package and the mutation testing, which the reviewer did not repeat.
