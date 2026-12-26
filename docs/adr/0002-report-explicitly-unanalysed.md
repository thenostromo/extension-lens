# ADR 0002: Mark the Foundation Report as Not Analyzed

- Status: Accepted
- Date: 2026-12-26

## Context

The first CLI foundation must not imply that source analysis exists.

## Decision

The first report contract uses `schema_version` `1.0.0`, and the CLI emits `analysis.status: NOT_ANALYZED` with an explanatory message. It records the target argument without opening target files.

## Consequences

The CLI is useful for exercising the report contract but does not answer functional questions about an extension. Later work can replace the status only when real analysis is implemented and tested.
