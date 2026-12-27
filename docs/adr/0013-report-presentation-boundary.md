# ADR 0013: Report presentation boundary

## Status

Accepted for EL-006A.

## Context

Accepted JSON report contracts 1.0.0 through 6.0.0 are frozen. Developers need a readable local report without changing those machine-readable contracts or repeating source analysis.

## Decision

Add a report presentation interface that consumes already serialized, validated report data. The JSON renderer remains the default. A separate Markdown renderer supports static v4/v5 data and explicitly selected v6 AI report fields. It performs no scanning, analysis, context construction, provider calls, source reads, or report mutation. An AI request is performed only by the existing explicitly authorized CLI path; rendering cannot initiate a second request. Metadata-only AI previews may be presented, while detailed context payload previews remain JSON-only.

Target- and provider-derived values are escaped and control / Unicode formatting characters removed. Link-like values use literal inline-code rendering. The renderer does not print source excerpts, inspectable context payloads, configuration defaults, or service argument values. Direct facts and selected source excerpts use independent short presentation-only labels (`F` and `S`) that resolve to original IDs and validated locations in the appendix. Presentation limits are deterministic and disclose omitted record and evidence counts without emitting short references that lack appendix entries. Serialized object maps are normalized locally instead of changing existing report serializers. Class-level route declarations require an ATTRIBUTE fact with class owner details and matching evidence; uncertain declarations remain neutral. Platform and semantic coverage statuses remain distinct from AI status.

## Consequences

Human-readable output can evolve independently of frozen JSON contracts. The Markdown output is a presentation, not a new serialized contract. It is not a general-purpose secret scanner and makes no guarantee that arbitrary sensitive strings are detected.

## Alternatives considered

Changing v4/v5 JSON shapes would break frozen contracts. Re-running analyzers inside the renderer would duplicate work and make presentation capable of changing analysis results. Both were rejected.
