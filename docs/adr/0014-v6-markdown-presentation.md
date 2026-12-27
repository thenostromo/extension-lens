# ADR 0014: Presenting validated AI reports in Markdown

## Status

Accepted for EL-006B.

## Context

The accepted v6 report contains validated AI interpretation alongside preserved v5 findings. Developers want a readable presentation while keeping the existing explicit authorization boundary, evidence attribution, and frozen JSON contracts intact.

## Decision

Extend the existing report renderer to consume the serialized v6 report. The renderer does not construct AI context, scan source files, call a provider, retry, or mutate report data. The CLI remains the only place that can initiate a provider request, and only through the existing explicit authorization and credential checks. Metadata-only preview may be rendered in Markdown without credentials. Detailed preview payloads remain JSON-only and Markdown combined with `--ai-preview-context` is rejected before provider creation.

Keep AI observations separate from direct facts and deterministic semantic observations. Present provider/model metadata, overall/upstream/AI statuses, transmission indicators, context selection metadata, observations, unknowns, and limitations using only validated report fields. Direct fact references use `F###`; selected excerpt references use the separate `S###` namespace. Each selected source reference resolves to the original excerpt ID and evidence ID, original range, actual selected range, redaction/truncation flags, and byte count. The renderer does not directly print source excerpt bodies or a detailed context payload. Provider-generated prose may quote sensitive values; Markdown escaping is formatting protection, not redaction or a general-purpose secret scanner.

Provider-generated text is untrusted and uses the existing safe literal renderer. Presentation caps disclose omitted records and references. Unsupported or missing citation targets are not emitted as short references; their omission is disclosed. A successful citation identifies supplied material but does not establish that the interpretation is factually correct.

## Consequences

AI Markdown preserves static findings when interpretation fails and displays the safe AI error code without raw transport diagnostics. `PREVIEW` is clearly offline and not a completed interpretation. `NOT_ANALYZED` is distinct from a completed empty result. Context truncation and upstream limitations remain visible. Rendering cannot trigger additional provider activity.

Markdown output is not a JSON contract, a secret scanner, or a universal Markdown-renderer security guarantee. AI interpretation may be incomplete or incorrect, and selected-context citations can only point to the material recorded in the validated v6 report.

## Alternatives considered

Rebuilding context in the renderer would create a second source-selection path and risk mismatched citations. Making the renderer call providers would bypass the one-request authorization flow. Showing excerpt text would expose source in ordinary report output. These alternatives were rejected.
