# ADR 0002: Mark the Foundation Report as Not Analyzed

- Status: Superseded for the current CLI by EL-003 and report contract 2.0.0
- Date: 2026-12-26

## Context

The first CLI foundation must not imply that source analysis exists.

## Decision

The first report contract uses `schema_version` `1.0.0`, and the CLI emits `analysis.status: NOT_ANALYZED` with an explanatory message. It records the target argument without opening target files.

## Consequences

This ADR records the original foundation decision for report contract 1.0.0. The current CLI uses the separate 2.0.0 contract and reports `NOT_ANALYZED` only when no supported source file was indexed. Contract 1.0.0 and its schema remain unchanged for compatibility.
