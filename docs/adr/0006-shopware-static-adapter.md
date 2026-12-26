# ADR 0006: Shopware Static Platform Adapter

- Status: Updated for EL-004A-FIX-001 review
- Date: 2026-12-26

## Context

ExtensionLens must keep its source scanner and evidence model independent from any extension platform. Shopware analysis needs Composer, PHP syntax, XML service declarations, and plugin configuration, while target code remains untrusted source data.

## Decision

Implement platform interpretation in `src/Platform/Shopware/`. The adapter consumes the scanner's indexed byte snapshots and PHP syntax, creates only direct source facts, and does not reread target files, load Shopware runtime packages, execute PHP, instantiate a container, or fetch XML schemas, DTDs, or entities. XML parsing is local, uses `LIBXML_NONET`, disables external resolution and entity substitution, and rejects DTD/entity declarations.

The new report contract is 3.0.0. Contracts 1.0.0 and 2.0.0 remain unchanged. Detection distinguishes `CONFIRMED`, `INCOMPLETE`, `ABSENT`, and `NOT_REQUESTED`; even confirmed declarations are not claims of runtime compatibility.

Dedicated analyzers cover platform detection, Composer metadata, Symfony XML services, Symfony event subscribers, Shopware plugin configuration, and SystemConfigService property accesses. Both `Resources/config/config.xml` and `src/Resources/config/config.xml` layouts are recognized. XML is validated structurally before extraction. PHP and YAML service configuration is inventoried as unsupported until EL-004B. Subscriber PHP declarations, DI service declarations, and static registration evidence are separate; none claims runtime container registration.

The adapter consumes scanner-owned bytes. PHP ASTs are parsed one file at a time and are not retained across the project. Facts and unresolved entries share the remaining analysis output budgets; reaching a cap changes report coverage and status. JSON evidence locations are resolved structurally so duplicate member names in separate Composer objects cannot point to the wrong source line.

## Consequences

The core remains usable without Shopware runtime dependencies. Platform output can be incomplete when declarations are dynamic, malformed, or use unsupported formats. All emitted facts carry evidence to the exact indexed snapshot. Full PHP service configuration support is deferred to EL-004B.
