# ADR 0012: Opt-in provider-assisted semantic interpretation

## Status

Proposed for EL-005B review.

## Context

Deterministic source and platform records describe observed declarations, but do not by themselves explain likely purpose, workflows, or conditions. Provider-assisted interpretation can help, provided the static layers remain authoritative for direct facts and source sharing is never implicit.

## Decision

Add a provider-independent interpretation service that receives a bounded context built from a validated v5 report and scanner-owned snapshots. `facts-only` excludes source excerpts; `selected-source` adds only excerpts selected by existing evidence ranges. Both transmitted modes require an explicit CLI authorization flag. An offline preview reveals the selected file/range inventory and size without invoking a provider.

Providers implement one interface. The initial OpenAI adapter sends one Responses API request with a strict structured output schema, no tools, a fixed HTTPS endpoint, bounded request/response sizes, and timeout. The model is user-selected and credentials come only from an environment variable. Provider responses are parsed and locally validated against the exact fact and selected evidence identifiers supplied in the request. AI observations remain in a separate v6 section.

Common secret patterns are redacted and sensitive file categories are excluded before context transmission. This is defense in depth, not a guarantee of complete secret removal; users must inspect the preview and consider provider terms before sharing source.

## Consequences

Static/default analysis remains deterministic, offline, and unchanged. AI interpretation may be incomplete or incorrect even when citations are valid. Provider errors preserve upstream findings and use a distinct exit code. The v6 contract is a draft and is not frozen by this ADR.

## References

- [Report contract 6.0.0](../report-contract-v6.md)
- [OpenAI Responses API](https://platform.openai.com/docs/api-reference/responses)
- [OpenAI Structured Outputs guide](https://developers.openai.com/api/docs/guides/structured-outputs)
