# JSON Report Contract 6.0.0

Contract 6.0.0 is the accepted, frozen opt-in format for provider-assisted interpretation. The CLI keeps contract 4.0.0 by default and contract 5.0.0 for `--semantic=static`. Only explicit `--semantic=ai` produces v6. Accepted contracts and schemas 1.0.0–6.0.0 are frozen. The Draft 2020-12 schema is `docs/schemas/report-v6.schema.json`.

## Explicit authorization and preview

An actual provider request requires `--allow-ai-transmission` for both context modes and `OPENAI_API_KEY` in the process environment. The model identifier is supplied by the user; ExtensionLens does not select or hardcode one.

```sh
extension-lens analyze ./plugin \
  --semantic=ai \
  --ai-provider=openai \
  --ai-model=<model> \
  --ai-context=selected-source \
  --allow-ai-transmission
```

`--ai-context=facts-only` sends validated facts, deterministic semantic records, and unresolved declarations without source excerpts. `--ai-context=selected-source` also sends bounded excerpts selected by evidence references from scanner-owned byte snapshots. `--ai-preview` builds the same local selection and emits `ai.status: PREVIEW`; it does not require credentials, does not contact a provider, and cannot be combined with `--allow-ai-transmission`. By default this preview is metadata-only. Add `--ai-preview-context` to expose the sanitized payload, exact serialized context string, SHA-256 digest, selected fact IDs, excerpt metadata, omitted context, and applicable limits. Detailed preview output may contain source excerpts and must be reviewed before any later transmission. Excerpts do not appear in ordinary v6 reports.

The request builder accepts `--ai-max-excerpt-bytes`, `--ai-max-excerpts`, `--ai-max-request-bytes`, and `--ai-max-output-tokens` limits. Output tokens default to 2048 and must be 16–16384, matching the documented Responses API minimum. The Responses API's `max_output_tokens` caps visible and reasoning output tokens. Context selection uses deterministic entry-point priority and stable identifiers. It selects a method body only when an existing semantic relationship establishes the fully qualified class and method identity and a matching validated method fact exists. Missing implementations remain limitations. Overlapping ranges are skipped in favor of the earlier selection.

Selected excerpt records distinguish original evidence ID and range from the unique excerpt ID and actual selected range. Redaction, truncation, and selected excerpt bytes are recorded. Redaction preserves original line breaks, including for multiline private-key blocks, so following source remains attributed to its original line. Preview digest and byte size describe the exact serialized context string used as the provider's context input. Preview limits distinguish the context byte budget from the final provider request byte limit and output-token limit. The final serialized HTTP request is independently checked before transport; byte and token limits do not guarantee an exact monetary cost.

## AI records, statuses, and evidence

The report preserves the validated v5 report and adds an `ai` section. Its status is `COMPLETE`, `PARTIAL`, `FAILED`, `NOT_ANALYZED`, or `PREVIEW`; provider and model identify the requested integration. `analysis.upstream_status` retains v5 status while overall status can become `PARTIAL` when AI interpretation fails or its context is truncated. Successful AI analysis over partial upstream input is also `PARTIAL`. A provider failure returns exit code 4, keeps validated upstream findings, and exposes only a safe failure code. A request rejected locally before transport records `transmission.attempted: false`. Invalid options, missing authorization, or missing credentials return exit code 2.

No provider request is made when upstream analysis is `NOT_ANALYZED` or no useful context remains after filtering. On an empty target, both preview forms use overall `analysis.status: NOT_ANALYZED`, `analysis.upstream_status: NOT_ANALYZED`, and `ai.status: PREVIEW`, with empty AI claims and both transmission flags false. This combination describes an offline preview of an empty context, not completed analysis. Preview remains available without useful upstream results and makes no provider request. `context_coverage.truncated` distinguishes unexpected bounds truncation from intentional context selection. A filtered empty context is represented as AI `NOT_ANALYZED`; it is not reported as a successful zero-capability interpretation.

`observations` cover purpose, functional areas, workflows, business conditions, component interactions, data reads and writes, external integrations, and configuration dependencies. `unknowns` identify behavior the supplied context cannot establish. Every substantive record must cite a supplied direct fact ID and/or selected excerpt ID. Selected excerpt IDs map locally to original evidence; they identify the actual material supplied. A local response validator rejects unknown IDs, empty support, duplicate identifiers, unsupported categories, oversized values, malformed responses, and excessive result counts. Stable IDs are generated locally from normalized content; no confidence scores are emitted.

Direct source facts, deterministic semantic observations, and AI interpretations remain separate report collections. A valid citation proves only that the cited material was supplied; it does not prove that the interpretation is correct. AI output does not establish runtime execution, effective configuration, guaranteed compatibility, or complete understanding. QA scenarios are out of scope.

## Provider and privacy boundary

The initial adapter sends a single JSON Schema constrained request to the OpenAI Responses API and supplies no tools. The implementation uses `max_output_tokens` and `text.format` JSON Schema configuration described by the [Responses API create reference](https://developers.openai.com/api/reference/resources/responses/methods/create) and [Structured Outputs guide](https://developers.openai.com/api/docs/guides/structured-outputs). The generic provider interface, request/response models, context builder, and validator do not depend on OpenAI SDK types. Ordinary source and static semantic analysis make no network request and do not require an AI SDK.

Context selection excludes recognized sensitive file and directory categories and redacts common credential declaration forms, authorization values, and connection strings in facts, deterministic semantic records, unresolved records, metadata, and excerpts. Authorization scheme and credential value are redacted together; replacements preserve line breaks. This is heuristic protection and cannot guarantee that every sensitive value is removed. Review the detailed offline preview and your provider's current data-use terms before transmitting proprietary or customer source code. API use can incur model-dependent charges; request-byte and output-token limits are not an exact monetary cost guarantee. When PHP cURL is available, the transport sets total and connect timeouts covering request, response headers, and body; exact wall-clock interruption during synchronous platform DNS resolution depends on libcurl's resolver implementation. The stream-wrapper fallback has per-operation timeouts and can exceed the configured total duration under slow repeated reads or header delivery. API keys are read from `OPENAI_API_KEY` and are never included in the request body, report, diagnostics, or logs.

## Mocked example

[`docs/examples/report-v6-ai-mocked.json`](examples/report-v6-ai-mocked.json) is generated from the synthetic integration fixture using a deterministic fake provider. Its `provider: "mocked"` and fixture model identify it as mocked output. CI validates the committed file itself against this schema and compares it with fresh fake-provider output. No paid API request is made in tests or CI.
