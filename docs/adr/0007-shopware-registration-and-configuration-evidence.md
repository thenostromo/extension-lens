# ADR 0007: Keep Shopware Registration and Configuration Evidence Scoped

- Status: Proposed with EL-004A-FIX-001
- Date: 2026-12-26

## Context

Shopware plugins commonly use Symfony service XML and event subscribers, while PHP/YAML declarations and runtime container behavior can be dynamic. Configuration defaults can contain values that should not be copied to a report. A source-only analyzer must avoid presenting declarations as proof of runtime behavior.

## Decision

Recognize Symfony's `EventSubscriberInterface` and parse only literal, unconditional event maps. Keep subscriber implementation, DI service declaration, and registration evidence from an explicit subscriber tag or applicable autoconfiguration setting as separate evidence-backed records. External class constants, dynamic handlers, and conditional maps remain unresolved.

Read `config.xml` only after validating the expected `config/card/input-field` structure and obtain field names from child `name` elements. Report field type, labels, and whether a default element exists, but do not include default contents. Detect SystemConfigService calls only through explicitly typed class properties and promoted properties, and only for the supported method set.

XML DTD/entity declarations are rejected before parsing independent of UTF-16/32 byte layout. All XML parsing disables network access and external resolution. Platform findings are capped by the remaining shared fact and unresolved budgets; hitting a cap makes the report partial.

## Consequences

Consumers can distinguish what PHP declares, what DI XML declares, and what source statically registers without inferring runtime container state. Configuration facts expose shape without copying default values. Limits and unresolved constructs remain visible in report coverage and diagnostics.
