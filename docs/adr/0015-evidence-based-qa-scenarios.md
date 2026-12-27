# ADR 0015: Evidence-backed deterministic QA recommendations

## Status

Proposed for EL-006C.

## Decision

Add an opt-in QA module that maps validated v4/v5/v6 report declarations to bounded deterministic manual recommendations. The module consumes report arrays, validates direct fact and evidence links, and keeps unresolved record references distinct from evidence. The v7 wrapper preserves the full upstream report. AI records remain upstream and never act as established factual input to QA rules.

The Shopware declaration mapping belongs to the platform adapter boundary. Recommendations state what a reviewer may investigate and require staging/disposable environments for side-effecting areas. Generation never runs checks or claims outcomes.

## Consequences

The default report and CLI behavior remain unchanged. QA coverage is independent from source and AI status. The Markdown renderer presents recommendations separately from findings and verified results. Contract v7 remains draft until review.
