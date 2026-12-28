# ADR 0019: Configurable AI execution limits and safe diagnostics

## Status

Accepted after EL-011-FIX-001 review and CI verification.

## Context

The provider request already carries an output-token ceiling, but the transport timeout was fixed and failures exposed little operational information. Troubleshooting must not add provider data, credentials, or source material to a report contract or ordinary command output.

## Decision

Keep the existing 30-second timeout as the backward-compatible default and allow an explicit 1–180 second timeout. Validate the value in CLI input, the OpenAI provider request boundary, and the HTTP transport. Pass the configured output-token limit into the serialized Responses API request as `max_output_tokens`.

Add an opt-in `--ai-diagnostics` option that writes to stderr. Its fields are limited to the effective model and local request limits, whether the transport was entered, HTTP status, allowlisted provider status and incomplete reason, validated non-negative token counts when present, elapsed milliseconds, and a safe local error code. It never includes credentials, response bodies, context payloads, or source excerpts. Diagnostics are not serialized into report data; contracts and schemas remain unchanged.

The cURL transport applies the configured total timeout to the HTTP operation, subject to platform DNS resolver behavior. The stream-wrapper fallback uses per-operation timeouts and cannot guarantee an absolute total wall-clock deadline. No automatic retries are added. Automated tests use mocked responses and transports only.

## Consequences

Static and deterministic analysis remain unchanged. AI diagnostics can explain incomplete output and local transport failure without turning provider internals into report data. Higher request or output limits may increase cost and still do not guarantee complete interpretation. The timeout remains bounded, but fallback transport timing is weaker than a cURL total deadline.

## References

- [AI report contract 6.0.0](../report-contract-v6.md)
- [AI architecture](../architecture.md)
- [OpenAI Responses API](https://platform.openai.com/docs/api-reference/responses)
