# ADR 0012: Opt-in provider-assisted semantic interpretation

## Status

Accepted after EL-005B technical review.

## Context

Deterministic source and platform records describe observed declarations, but do not by themselves explain likely purpose, workflows, or conditions. Provider-assisted interpretation can help, provided the static layers remain authoritative for direct facts and source sharing is never implicit.

## Decision

Add a provider-independent interpretation service that receives a bounded context built from a validated v5 report and scanner-owned snapshots. `facts-only` excludes source excerpts; `selected-source` adds only excerpts selected by existing evidence ranges. Both transmitted modes require an explicit CLI authorization flag. The default offline preview reveals metadata only; an explicitly requested detailed preview reveals the same sanitized context payload and digest that would be used for provider context, without invoking a provider or requiring credentials.

Providers implement one interface. The initial OpenAI adapter sends one Responses API request with a strict structured output schema, `max_output_tokens` (minimum 16), no tools, a fixed HTTPS endpoint, and bounded request/response sizes. When ext-curl is present, its total timeout covers connection, headers, and body, subject to the platform resolver behavior. The stream-wrapper fallback has per-operation timeouts and cannot guarantee a strict total wall-clock deadline. The model is user-selected and credentials come only from an environment variable. Provider responses are parsed and locally validated against the exact fact and selected excerpt identifiers supplied in the request. Excerpt identifiers map to original evidence and actual selected ranges. Method implementation excerpts are preferred only when supported by explicit semantic relationships and validated method facts. AI observations remain in a separate v6 section.

Common credential forms are redacted and sensitive file and directory categories are excluded before context transmission. Authorization scheme and credential value are redacted together, and multiline replacements retain source line breaks. This is defense in depth, not a guarantee of complete secret removal; users must inspect detailed preview output and consider provider terms before sharing source. The context digest covers the exact serialized provider context input; request bytes and output-token limits do not guarantee exact cost. Local request rejections record that transport was not attempted.

## Consequences

Static/default analysis remains deterministic, offline, and unchanged. AI interpretation may be incomplete or incorrect even when citations are valid. Provider errors preserve upstream findings and use a distinct exit code. Report contract 6.0.0 is accepted and frozen; future structural or semantic changes require a new version.

## References

- [Report contract 6.0.0](../report-contract-v6.md)
- [OpenAI Responses API](https://platform.openai.com/docs/api-reference/responses)
- [OpenAI Structured Outputs guide](https://developers.openai.com/api/docs/guides/structured-outputs)
