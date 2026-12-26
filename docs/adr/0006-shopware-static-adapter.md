# ADR 0006: Shopware Static Platform Adapter

- Status: Accepted for EL-004A
- Date: 2026-12-26

## Context

ExtensionLens must keep its source scanner and evidence model independent from any extension platform. Shopware analysis needs Composer, PHP syntax, XML service declarations, and plugin configuration, while target code remains untrusted source data.

## Decision

Implement platform interpretation in `src/Platform/Shopware/`. The adapter consumes the scanner's indexed byte snapshots and PHP syntax, creates only direct source facts, and does not reread target files, load Shopware runtime packages, execute PHP, instantiate a container, or fetch XML schemas, DTDs, or entities. XML parsing is local, uses `LIBXML_NONET`, disables external resolution and entity substitution, and rejects DTD/entity declarations.

The new report contract is 3.0.0. Contracts 1.0.0 and 2.0.0 remain unchanged. Detection distinguishes `CONFIRMED`, `INCOMPLETE`, `ABSENT`, and `NOT_REQUESTED`; even confirmed declarations are not claims of runtime compatibility.

Common XML service declarations and `Resources/config/config.xml` are analyzed statically. PHP and YAML service configuration is inventoried as unsupported until EL-004B. Subscriber declarations, service registration, and runtime event execution are reported as distinct concepts.

## Consequences

The core remains usable without Shopware runtime dependencies. Platform output can be incomplete when declarations are dynamic, malformed, or use unsupported formats. All emitted facts carry evidence to the exact indexed snapshot. Full PHP service configuration support is deferred to EL-004B.
