# ADR 0001: Keep the Core Platform Neutral

- Status: Accepted
- Date: 2026-12-26

## Context

ExtensionLens plans to support Shopware 6 first, with other platforms possible later. The report and CLI foundation should not be coupled to a platform SDK.

## Decision

Keep the initial application and report model independent of Shopware packages. Platform interpretation will be added through future platform analyzers.

## Consequences

The core remains reusable, while platform-specific behavior has no implementation in EL-002. Future adapter interfaces should be introduced when a concrete analyzer needs them.
