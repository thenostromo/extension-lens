# Pre-release development changelog

This archival copy preserves the detailed development changelog as it stood immediately before the v0.1.0 public-facing changelog was prepared. Entries are historical engineering notes, not a list of supported product capabilities.

# Changelog

## EL-007-FIX-004 — in progress

- Select bounded QA recommendations round-robin across eligible categories, with deterministic category/title/ID ordering and later-category representation at the 1,000-object intermediate bound.
- Preserve the v7.0.1 report shape, stable scenario IDs and references; count intermediate and output omissions and mark QA coverage PARTIAL.
- Regenerate active v7.0.1 static and mocked AI-composed JSON/Markdown examples.

## EL-007-FIX-003 — in progress

- Add active report/schema patch revisions 5.0.1 and 7.0.1 while preserving historical contracts and schemas 1.0.0–7.0.0 byte-for-byte.
- Correct the v5.0.0 conditional-required placement in v5.0.1; point v7.0.1 to v4.0.0, v5.0.1, and v6.0.0.
- Add offline Draft 2020-12 meta-schema validation and local active-reference checks, with historical schema defects reported separately.
- Update active CLI and Markdown versions, patch contract docs, examples, and regression coverage.


## EL-007-FIX-002 — in progress

- Reserve bounded fact and unresolved-record capacity for requested or potentially applicable platform analysis without changing global scanner ceilings; `--platform=none` retains the full generic-output budget.
- Protect metadata/detection records within platform capacity, cap service declarations, prioritize root Composer metadata at the bounded scanner file limit, and document trade-offs in ADR 0016.
- Revalidate the original immutable EL-007 snapshots and record the SwagMigrationAssistant improvement, retained OpenBlogware/Frosh DAL findings, deterministic output, and remaining coverage/QA limits in a separate follow-up report.
- Final acceptance: classify XML, YAML, and PHP service unresolved records explicitly under a shared service-specific cap; preserve unrelated integration diagnostics after service saturation and mark capped platform analysis partial. ADR 0016 is accepted.

## EL-007-FIX-001 — in progress

- Resolve DAL field constructor arguments with field-specific Shopware 6.6/6.7 signatures, keep unknown required property names unresolved, and resolve only directly declared literal `self::ENTITY_NAME` constants.
- Preserve frozen report schemas 1.0.0–7.0.0; add a separate real-extension follow-up validation for OpenBlogware and FroshPlatformTemplateMail.
- Final acceptance correction: resolve DAL entity constant names case-sensitively and distinguish scoped snapshot counts from scanner-indexed counts.

## EL-006C — in progress

- Add opt-in contract 7.0.0 with bounded evidence-backed manual QA recommendations from validated reports.
- Keep direct facts, unresolved declarations, deterministic semantic records, AI interpretation, and QA recommendations distinct.
- Add separate Markdown QA presentation and synthetic static/mocked examples.
- EL-006C-FIX-001: exclude PHP class-level route prefixes from endpoint recommendations, bound scenario text and references, scope event citations to individual subscriptions, and validate v7 cross-record/status consistency.
- EL-006C-FIX-002: restrict controlled route requests to effective-registry-confirmed paths and methods, preserve supported DAL field/extension details and scheduled task handler methods, and close Unicode string-boundary edge cases.
- EL-006C acceptance: accept and freeze report contract and schema 7.0.0; mark ADR 0015 accepted.

## EL-006A — in progress

- Add opt-in deterministic Markdown presentation for validated v4 and v5 reports while keeping JSON output as the default and preserving frozen JSON contracts 1.0.0–6.0.0.
- Add evidence appendix, explicit unresolved declarations, safe selected-field rendering, transparent presentation limits, and reproducible synthetic fixture examples.
- Record the EL-005B controlled live evaluation as PARTIAL, including the successful interpretation and incomplete-context / unsuccessful-attempt limitations.
- EL-006A-FIX-001: normalize object maps; clarify route, platform, and semantic coverage; render DAL/service attributes; harden literal Markdown values; and use bounded short evidence references.
- EL-006A final acceptance: preserve class-level route declaration owner and fields and keep incomplete auto-detection uncertainty visible.

## EL-006B — in progress

- Add opt-in Markdown presentation for validated v6 AI reports while retaining static v4/v5 rendering and JSON as the default.
- Keep metadata-only AI previews offline and detailed context previews JSON-only; separate fact and selected excerpt references.
- Add a reproducible mocked provider Markdown example and byte-for-byte CI check.
- EL-006B-FIX-001: preserve upstream semantic sections in v6 Markdown; restrict AI fact references to selected context; validate selected excerpt paths and evidence mappings; retain findings under uncertain platform detection.
- EL-006B accepted: v6 AI Markdown presentation and its evidence attribution boundary are accepted; ADR 0014 is accepted.

## EL-005A — accepted

- Finalize documentation for accepted and frozen report contract 4.0.0, including the supported scheduled-task handler method.
- Add opt-in deterministic semantic capability observations and explicit component relationships in accepted, frozen report contract 5.0.0.

## EL-005B — accepted

- Add an explicit opt-in AI interpretation pipeline with bounded facts-only and selected-source context, offline preview, response evidence validation, and accepted, frozen report contract 6.0.0.
- Add an optional OpenAI Responses API adapter without an AI SDK; automated tests use deterministic fake output and mocked HTTP transport.
- Add inspectable sanitized context preview, sensitive directory and credential filtering, explicit excerpt identities/ranges, relationship-backed method implementation selection, output-token bounds, and accurate request-attempt and AI coverage status.
- EL-005B-FIX-002: redact authorization schemes and opaque credentials together, preserve line breaks through multiline secret redaction, allow empty-target previews as `NOT_ANALYZED` upstream plus AI `PREVIEW`, enforce the Responses API's 16-token minimum, and qualify transport deadline guarantees by backend.

## Previous — EL-004B

## Unreleased — EL-004B

- Add static Symfony YAML and PHP `ContainerConfigurator` service declarations to the common service model.
- Add evidence-backed Shopware route, console command, scheduled task, migration, DAL, and plugin lifecycle records in report contract 4.0.0.
- Preserve accepted report schemas 1.0.0, 2.0.0, and 3.0.0 unchanged.

- Harden configurator scope, canonical helper resolution, service and tag bounds, service-tag fact links, class-level routes, XML safety, standard migration parameters, and EntityExtension field extraction.
- Keep unsupported or ambiguous declarations unresolved, preserve unknown booleans as null, and prevent v3 serialization of advanced reports.

All notable changes to ExtensionLens are documented here.

- EL-004A final acceptance: remove the out-of-schema alias property, validate XML factories with explicit boolean logic, and freeze accepted report contracts and schemas 1.0.0, 2.0.0, and 3.0.0.
- EL-004A-FIX-001: harden Shopware subscriber recognition, Symfony service registration evidence, configuration parsing, SystemConfigService access detection, XML safety, output limits, and Composer evidence locations.
- EL-004A: add platform detection and static Shopware analysis for Composer metadata, XML services, event subscribers, and plugin configuration; add report contract 3.0.0.
- Preserve report schemas 1.0.0 and 2.0.0 unchanged.
- EL-003-FIX-001: harden PHP name resolution, bounded enumeration and AST report limits, local path handling, UTF-8 reporting, evidence links, status/coverage integrity, and CLI help.
- EL-003: add bounded local source indexing, PHP 5.x AST fact extraction, evidence validation, and report contract 2.0.0.
- EL-002-FIX-001: define CLI exit codes, preserve raw JSON output, validate report schemas, and harden Composer binary loading.
- Establish the Composer project, CLI, report contract 1.0.0, synthetic fixtures, quality tooling, and project documentation.

