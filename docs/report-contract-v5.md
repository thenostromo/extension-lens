# JSON Report Contract 5.0.0

Contract 5.0.0 is the accepted, frozen contract for opt-in deterministic semantic analysis. The default CLI remains contract 4.0.0. Versions 1.0.0–5.0.0 and their schemas are accepted and frozen. Any structural or semantic change requires a new exact contract version and schema; do not modify this schema or its accepted payload in place. The schema is `docs/schemas/report-v5.schema.json` (JSON Schema Draft 2020-12).

Run the opt-in mode with:

```sh
extension-lens analyze ./plugin --semantic=static
```

The v5 report preserves the v4 source index, platform records, direct `facts`, `evidence`, and `unresolved` collections. It adds `analysis.stage: SEMANTIC_ANALYSIS` and a `semantic` section with separate coverage, capabilities, and relationships. Semantic records are derived groupings, never direct code facts.

## Capability records

Each capability has a stable content-derived identifier, one category, a factual title and description, explicitly related components, one or more supporting direct fact IDs, and limitations. Supported categories are `EVENT_DRIVEN_INTEGRATION`, `HTTP_ENTRY_POINT`, `CLI_COMMAND`, `SCHEDULED_PROCESSING`, `CONFIGURATION_ACCESS`, `DATABASE_MIGRATION`, `DAL_INTEGRATION`, `PLUGIN_LIFECYCLE`, and `SERVICE_DECORATION`.

The analyzer creates a capability only from an existing supported integration record that has valid direct fact references. Scope-only or defaults-only class route declarations do not establish HTTP entry points. Route identity must come from a declared literal route name or path; method relationships use `ControllerClass::method` identities. Dynamic route values remain unresolved and do not become positive claims. It does not infer a capability from a class name. It does not assert runtime execution, effective configuration, business outcomes, security, or compatibility.

## Relationships

Supported relationship kinds are `SUBSCRIBER_HANDLER`, `SCHEDULED_TASK_HANDLER`, `CONTROLLER_ROUTE`, `COMMAND_METHOD`, `SERVICE_DECORATION`, and `DAL_EXTENSION_DEFINITION`. A relationship is emitted only when the upstream static analyzer established both endpoints and the associated declarations. Similar names or co-location in one file are insufficient.

The declared scheduled task handler method is the method reported by the upstream task handler analyzer (currently `run()` where present). Missing handler methods do not produce a method relationship.

## Coverage and limits

`semantic.coverage.status` is `COMPLETE`, `PARTIAL`, or `NOT_ANALYZED`. `COMPLETE` means the supported deterministic grouping rules completed for the upstream records; it does not mean the extension's functionality is fully understood. `PARTIAL` preserves the actual upstream v4 report status and is also used when unresolved declarations, malformed or unsupported configuration inventory, or semantic result limits leave coverage incomplete. Semantic `COMPLETE` is never emitted for upstream `PARTIAL` or `NOT_ANALYZED`. An unavailable semantic pass (`NOT_ANALYZED`) is distinct from a completed pass that found zero supported capabilities. Descriptions use only literal values present in validated upstream records, including event names and handlers, route names/paths/methods, command names/methods, task names/intervals, configuration keys/access methods, migration operation categories, DAL entities/repository operations, lifecycle method names, and decorated service IDs. Limitations are attached to individual declarations where values remain incomplete. The initial limits are 500 capability records and 1,000 relationships. Output is sorted by stable ID before truncation. Before serialization, cross-record checks verify that every semantic observation has non-empty, unique, in-report direct fact references, that record IDs are unique, and that status and coverage counts match emitted records.

When `--platform=none` is selected, or no platform analysis is available, the semantic section has `NOT_ANALYZED` coverage and no capabilities or relationships. A source report with overall `NOT_ANALYZED` likewise has no semantic claims. No provider, network request, code execution, source transmission, or whole-source output is involved.

## Example

[`docs/examples/report-v5-semantic.json`](examples/report-v5-semantic.json) is a complete serialized report generated directly by the documented CLI invocation from the synthetic integration fixture. The schema pipeline validates the committed file itself as UTF-8 JSON, validates it against the v5 schema, and compares it byte-for-byte with fresh CLI output. It contains each initial capability category and explicit component relationships.

This static observation layer is distinct from possible future AI interpretation. AI analysis is not implemented by contract 5.0.0.
