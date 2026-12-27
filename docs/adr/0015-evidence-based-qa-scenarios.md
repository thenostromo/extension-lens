# ADR 0015: Evidence-backed deterministic QA recommendations

## Status

Accepted for EL-006C.

## Decision

Add an opt-in QA module that maps validated v4/v5/v6 report declarations to bounded deterministic manual recommendations. The module consumes report arrays, validates direct fact and evidence links, and keeps unresolved record references distinct from evidence. The v7 wrapper preserves the full upstream report. AI records remain upstream and never act as established factual input to QA rules.

The Shopware declaration mapping belongs to the platform adapter boundary. Recommendations state what a reviewer may investigate and require prior review plus isolated staging/disposable environments with synthetic data for side-effecting areas. Generation never runs checks or claims outcomes. A PHP class-level route declaration is a prefix/default record, not a standalone endpoint. A source route declaration never supplies a request target by itself: controlled requests use only exact paths and methods confirmed by the isolated test installation's effective route registry, after handler side effects have been reviewed. Each subscription recommendation cites its own subscription and, when available, the parent subscriber declaration rather than unrelated handlers; handler effects are reviewed before controlled dispatch. DAL recommendations preserve only the available field names/types and explicit extension relationships, while scheduled task method relationships remain declarations rather than runtime dispatch claims.

Each output scenario is checked against the exact upstream fact/evidence records and unresolved locator. Evidence must belong to a fact referenced by that same scenario. Scenario text is bounded to the v7 field limits, references are not truncated, and candidates that exceed reference limits are omitted with partial QA coverage and explicit counts. At most 1,000 candidate scenario objects are retained before the configurable presentation count is applied. `candidate_count` equals generated plus omitted scenarios. The validator enforces scenario ID uniqueness, per-scenario reference uniqueness, count/status consistency, and the relationship between upstream partial coverage and QA status.

## Consequences

The default report and CLI behavior remain unchanged. QA coverage is independent from source and AI status. The Markdown renderer presents recommendations separately from findings and verified results. Report contract and schema 7.0.0 are accepted and frozen.
