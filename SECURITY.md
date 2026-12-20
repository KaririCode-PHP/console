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

Report vulnerabilities privately to [security@kariricode.org](mailto:security@kariricode.org) — please do
not open a public issue. Include the affected version, a reproduction and the
impact you observed.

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

## Verification

`composer security` = `composer audit` + secret scan (`kcode secret:scan`)
+ the PHPUnit `security` group. The threat model is in
[docs/security/SECURITY.md](docs/security/SECURITY.md) and the Level 1 assessment in
[docs/security/ASVS-5.0-L1-assessment.md](docs/security/ASVS-5.0-L1-assessment.md).
