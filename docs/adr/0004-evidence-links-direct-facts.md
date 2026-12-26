# ADR 0004: Link Direct Facts to Source Evidence

- Status: Accepted
- Date: 2026-12-26

## Context

AST output must be auditable without implying that syntax structure reveals business purpose.

## Decision

Every extracted PHP fact is classified `DIRECT_CODE_FACT` and references a stable evidence identifier. Evidence contains only a relative path, valid line range, and the digest from the exact scanner byte snapshot. A validator confirms index membership, matching hashes, valid line bounds, relative paths, unique identifiers, and fact links. Dynamic call names are kept in `unresolved` when their names are not static.

## Consequences

Consumers can trace facts to the analyzed snapshot without receiving whole source files. Symbol extraction reports code structure only and does not infer intent or runtime behavior.
