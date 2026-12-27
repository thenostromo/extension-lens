# ADR 0011: Deterministic evidence-backed semantic observations

## Status

Accepted for EL-005A.

## Context

Direct code facts and platform integration declarations answer what syntax and declarations were observed. Users also need a compact grouping of those records by capability, without mistaking a grouping for a newly extracted fact or runtime conclusion.

## Decision

Add an opt-in semantic report layer that consumes a typed, platform-neutral input assembled after scanning and platform analysis. Platform adapters map their validated integration records into semantic candidates; the semantic core validates references, orders records, and applies shared output limits. Rules group only existing evidence-backed integration records. Derived capabilities and relationships carry stable identifiers and supporting direct fact IDs, and remain in a dedicated `semantic` section. They never enter the direct `facts` collection.

The initial categories cover event-driven integrations, HTTP entry points, CLI commands, scheduled processing, configuration access, migrations, DAL declarations, lifecycle methods, and service decoration. Relationships are emitted only where an upstream analyzer already recorded the declaration. No call graph, runtime execution, causal inference, effective configuration, or business outcome is inferred.

Semantic output is bounded and deterministically ordered. `--semantic=static` opts into report 5.0.0; default CLI output and accepted report contracts 1.0.0–5.0.0 remain unchanged and frozen. No AI provider or network integration is part of this decision.

## Consequences

Semantic coverage can be partial whenever the upstream analysis is partial, a declaration is unresolved, or a semantic output cap is reached. Source-only runs and `NOT_ANALYZED` results contain no platform-specific semantic claims. Future AI interpretation requires a separate design and explicit source-sharing authorization.

## References

- [Report contract 5.0.0](../report-contract-v5.md)
- [Report contract 4.0.0](../report-contract-v4.md)
