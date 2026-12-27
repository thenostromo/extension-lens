# ADR 0013: Report presentation boundary

## Status

Accepted for EL-006A.

## Context

Accepted JSON report contracts 1.0.0 through 6.0.0 are frozen. Developers need a readable local report without changing those machine-readable contracts or repeating source analysis.

## Decision

Add a report presentation interface that consumes the already serialized, validated report data. The JSON renderer remains the default. A separate Markdown renderer supports v4 and v5 data and explicitly selects fields for presentation. It performs no scanning, analysis, provider calls, source reads, or report mutation. AI mode with Markdown output is rejected before provider creation; AI-enhanced rendering is out of scope for EL-006A.

Target-derived values are escaped and control / Unicode formatting characters removed. Link-like values use literal inline-code rendering. The renderer does not print source excerpts, configuration defaults, or service argument values. Evidence references resolve through direct fact and evidence records and use short presentation-only labels that map to the original IDs in the appendix. Presentation limits are deterministic and disclose omitted record and evidence counts without emitting short references that lack appendix entries. Serialized object maps are normalized locally instead of changing existing report serializers. Route defaults are identified only by matching class-level Route attribute and evidence; unresolved route handlers stay neutral. Platform and semantic coverage statuses remain distinct.

## Consequences

Human-readable output can evolve independently of frozen JSON contracts. The Markdown output is a presentation, not a new serialized contract. It is not a general-purpose secret scanner and makes no guarantee that arbitrary sensitive strings are detected.

## Alternatives considered

Changing v4/v5 JSON shapes would break frozen contracts. Re-running analyzers inside the renderer would duplicate work and make presentation capable of changing analysis results. Both were rejected.
