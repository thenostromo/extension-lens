# ADR 0005: Bound Static Facts and Preserve Name Resolution State

- Status: Accepted
- Date: 2026-12-26

## Context

The PHP parser's NameResolver can identify declarations, imports, aliases, and some call names. An unqualified namespaced function can remain ambiguous because PHP may fall back to a global function. First-class callable syntax creates a callable value and does not invoke its target. A small PHP file can still contain enough nodes to produce an unbounded report.

## Decision

Keep original spelling and statically resolved spelling in fact details when resolution is unique. Route ambiguous or dynamic references to `unresolved` with their resolution state. Treat NameResolver errors as file-level analysis errors and discard that file's facts. Report first-class callable syntax with distinct callable-reference fact kinds. Apply independent configurable limits to facts and unresolved records.

## Consequences

Reports do not claim a unique target when syntax and PHP fallback rules do not provide one. Reaching either output bound produces an issue and a `PARTIAL` status. No business meaning is inferred from names or syntax.
