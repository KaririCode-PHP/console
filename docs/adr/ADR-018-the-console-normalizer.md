# ADR-018 — The console normalizer, and kariricode/router as a dependency

**Status:** Accepted
**Date:** 2026-12-13
**Component:** KaririCode\Console 4.8
**ARFA:** 1.3 (§6.2 Core conformance; §7 protocol abstraction layer)

## Context

ARFA 1.3 §6.2 requires, at the Core level, a protocol abstraction for the
request/response protocols: HTTP, CLI, gRPC unary and GraphQL queries and
mutations. In the ecosystem the abstraction is kariricode/router's
`RequestNormalizer` and `NormalizedRequest` (kariricode/framework ADR-015):
each protocol package implements the normalizer for its native request.
kariricode/http, grpc, graphql, websocket and sse do, and require
kariricode/router for it. The command line had none, so a handler or a
flow could be reached over every protocol of the Core level except the
console.

The router's own documentation names the shape: `RUN` as the method and
the command name as the path. Console requires only PHP, PSR contracts,
kariricode/contract and kariricode/exception; the router is a sibling
component whose runtime requirements are PHP and kariricode/exception.

## Decision

- `Integration\ConsoleNormalizer` implements the router's
  `RequestNormalizer`. It accepts a `CommandContext` and normalizes it to
  `RUN` and `/<command name>`, with the context as the original request.
  `ConsoleNormalizer::METHOD` holds `RUN`.
- Another object fails with 9008, `UnsupportedRequestException`, of the
  `Validation` family: the router asks `canNormalize()` first, so only a
  caller that skipped it reaches the failure.
- `composer.json` requires kariricode/router `^4.2`, as the other protocol
  packages do. It is the second sibling the console depends on, after
  kariricode/exception (ADR-014).

## Consequences

- Every protocol of ARFA's Core level has a normalizer: the same routes and
  handlers serve a command, a request and an RPC.
- Every installation of Console carries kariricode/router; it adds no
  further dependency.

## Alternatives Considered

- **The normalizer in kariricode/router.** Rejected: the router cannot name
  the console's types, and each protocol package owns its normalizer.
- **The normalizer in kariricode/cli.** Rejected: cli is the developer
  toolchain, not the command line's protocol package.
- **kariricode/router as a suggestion only.** Rejected: the class
  implements the router's interface, and the toolchain analyses it against
  the installed dependencies.

## References

- ARFA 1.3 §6.2, §6.5 and Appendix D (Core conformance checklist).
- kariricode/router `RequestNormalizer` (its ADR-002, the protocol-agnostic
  design); kariricode/framework ADR-015.
- ADR-014 (contract exception families), ADR-017 (exit codes by failure
  family).
