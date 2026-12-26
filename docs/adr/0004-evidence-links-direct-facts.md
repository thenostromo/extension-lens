# ADR 0004: Link Direct Facts to Source Evidence

- Status: Accepted
- Date: 2026-12-26

## Context

AST output must be auditable without implying that syntax structure reveals business purpose.

## Decision

Every extracted PHP fact is classified `DIRECT_CODE_FACT` and references a stable evidence identifier. Evidence contains only a relative path, valid line range, and the digest from the exact scanner byte snapshot. Name facts retain source spelling and a statically resolved spelling when available; ambiguous and dynamic names go to `unresolved` with their resolution state. A validator confirms index membership, matching hashes, valid line bounds, relative paths, unique identifiers, unresolved source references, and fact links. Report integrity checks enforce status and coverage consistency and reject facts or evidence for `NOT_ANALYZED`.

## Consequences

Consumers can trace facts to the analyzed snapshot without receiving whole source files. Symbol extraction reports code structure only and does not infer intent or runtime behavior.
