# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

Report vulnerabilities privately to <security@kariricode.org> — please do
not open a public issue. Include the affected version, a reproduction and the
impact you observed.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported versions

Start with the [latest stable release](https://github.com/KaririCode-PHP/console/releases/latest).
If an older version is affected, include it in the report. An older release
is not a backport commitment unless it is explicitly listed as maintained.

## Dependency remediation (OWASP ASVS 5.0 V15.1.1)

- **Runtime:** kariricode/contract, kariricode/exception, kariricode/router
  (the console normalizer, ADR-018) and two PSR interface packages
  (`psr/log`, `psr/event-dispatcher`) besides PHP and `ext-mbstring`;
  enforced by the conformance suite.
- **Development tooling** (PHPUnit, PHPStan, Psalm, Infection, php-cs-fixer) is
  never shipped. `composer security` runs `composer audit`; a release is
  blocked while any advisory is reported, so affected tooling is remediated
  before the next release.

## Supply chain

- Runtime dependencies: `kariricode/contract` (the interfaces of the service
  provider and the configuration provider), `kariricode/exception` (the bases
  and the categories of the exceptions), `kariricode/router` (the interface of
  the console normalizer, ADR-018), `psr/log` and `psr/event-dispatcher` (the
  logger and the event dispatcher that the application can pass in), and the PHP
  extension mbstring (escaping and the width of text).
- `composer.lock` and `devkit.lock` are committed. `composer security` audits
  the runtime and the toolchain, scans the tree for secrets and runs the tests
  of the groups `security` and `fail-closed`. CI runs it on `main` and on every
  pull request.
- `composer sbom` writes a CycloneDX 1.5 document from both locks. Run it on the
  tag of the release that you use.
- CI checks the signed tag, the SHA-256 and the build attestation of KaririCode
  DevKit before it runs, and pins every action by its full commit SHA.
- Each release since 4.6.0 is a signed tag (Specification 4.11.0 §32.2).

## Verification

`composer security` = `composer audit` + secret scan (`kcode secret:scan`)
+ the PHPUnit groups `security` and `fail-closed`. The threat model is in
[docs/security/SECURITY.md](docs/security/SECURITY.md) and the Level 1 assessment in
[docs/security/ASVS-5.0-L1-assessment.md](docs/security/ASVS-5.0-L1-assessment.md).
