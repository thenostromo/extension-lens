# JSON Report Contract 6.0.0 (Draft)

Contract 6.0.0 is an opt-in draft for provider-assisted interpretation. The CLI keeps contract 4.0.0 by default and contract 5.0.0 for `--semantic=static`. Only explicit `--semantic=ai` produces v6. Accepted contracts and schemas 1.0.0–5.0.0 remain frozen. The Draft 2020-12 schema is `docs/schemas/report-v6.schema.json`.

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

`--ai-context=facts-only` sends validated facts, deterministic semantic records, and unresolved declarations without source excerpts. `--ai-context=selected-source` also sends bounded excerpts selected by evidence references from scanner-owned byte snapshots. `--ai-preview` builds the same local selection and emits a v6 report with `ai.status: PREVIEW`; it does not require credentials, does not contact a provider, and cannot be combined with `--allow-ai-transmission`.

The request builder accepts configurable `--ai-max-excerpt-bytes`, `--ai-max-excerpts`, and `--ai-max-request-bytes` limits. It orders source facts by deterministic entry-point priority and stable identifiers, then truncates with explicit limitations. Preview output reports paths, evidence ranges, selected byte counts, fact/evidence counts, and limitations; it omits excerpt text.

## AI records and evidence

The report preserves the complete validated v5 report and adds an `ai` section. Its status is `COMPLETE`, `PARTIAL`, `FAILED`, `NOT_ANALYZED`, or `PREVIEW`; provider and model identify the requested integration. Context coverage records mode, selected files and evidence ranges, included fact/evidence counts, context size, and truncation/exclusion limitations. `transmission.authorized` and `transmission.attempted` are separate booleans. A provider failure returns exit code 4, keeps validated upstream findings, and exposes only a safe failure code. Invalid options, missing authorization, or missing credentials return exit code 2.

`observations` cover purpose, functional areas, workflows, business conditions, component interactions, data reads and writes, external integrations, and configuration dependencies. `unknowns` identify behavior the supplied context cannot establish. Every substantive observation must cite a supplied direct fact ID and/or a selected source evidence ID. A local response validator rejects unknown IDs, empty support, duplicate identifiers, unsupported categories, oversized values, malformed responses, and excessive result counts. Stable IDs are generated locally from normalized content; no confidence scores are emitted.

Direct source facts, deterministic semantic observations, and AI interpretations remain separate report collections. A valid citation proves only that the cited material was supplied; it does not prove that the interpretation is correct. AI output does not establish runtime execution, effective configuration, guaranteed compatibility, or complete understanding. QA scenarios are out of scope.

## Provider and privacy boundary

The initial adapter sends a single JSON Schema constrained request to the OpenAI Responses API and supplies no tools. The implementation uses the Responses endpoint and `text.format` JSON Schema configuration described by the [OpenAI Responses API documentation](https://platform.openai.com/docs/api-reference/responses) and [Structured Outputs guide](https://developers.openai.com/api/docs/guides/structured-outputs). The generic provider interface, request/response models, context builder, and validator do not depend on OpenAI SDK types. Ordinary source and static semantic analysis make no network request and do not require an AI SDK.

Context selection excludes recognized sensitive file categories and redacts common credential patterns. This is heuristic protection and cannot guarantee that every sensitive value is removed. Review the offline context preview and your provider's current data-use terms before transmitting proprietary or customer source code. API use can incur model-dependent charges. API keys are read from `OPENAI_API_KEY` and are never included in the request body, report, diagnostics, or logs.

## Mocked example

[`docs/examples/report-v6-ai-mocked.json`](examples/report-v6-ai-mocked.json) is generated from the synthetic integration fixture using a deterministic fake provider. Its `provider: "mocked"` and fixture model identify it as mocked output. CI validates the committed file itself against this schema and compares it with fresh fake-provider output. No paid API request is made in tests or CI.
