# JSON Report Contract 3.0.0

Contract 3.0.0 adds platform interpretation to the source report. This accepted contract and its schema are frozen. Contracts 1.0.0 and 2.0.0 and their schemas remain unchanged. The Draft 2020-12 schema is `docs/schemas/report-v3.schema.json`.

The CLI accepts `--platform=auto` (default), `--platform=shopware`, or `--platform=none`. `auto` runs Shopware analysis when an indicator is present or source coverage is incomplete; otherwise it reports `ABSENT`. `NOT_ANALYZED` source results always produce `INCOMPLETE` detection with `coverage_complete: false`, never definitive absence. `shopware` runs the adapter even when indicators are absent. `none` returns source-index findings without platform interpretation.

## Platform detection

Detection uses only verifiable source declarations: Composer package type, `extra.shopware-plugin-class`, a `shopware/core` dependency constraint, and PHP inheritance from `Shopware\Core\Framework\Plugin`. `CONFIRMED` requires the declared plugin class to be present and extend the Shopware base class, together with the Composer plugin type and class declaration. `INCOMPLETE` means some but not all required markers are present, source coverage is incomplete, or a platform output limit was reached. `ABSENT` means no supported Shopware marker was found in complete source coverage. `NOT_REQUESTED` applies to `--platform=none`.

Even `CONFIRMED` describes declarations. It does not assert that the plugin installs, runs, or is compatible with a particular Shopware runtime.

## Static platform data

- `plugin_metadata` includes Composer package name, declared version, declared plugin class, the literal `shopware/core` constraint, dependencies, and available labels. Missing values remain `null` or empty maps.
- `services` contains supported literal elements from structurally valid Symfony `services.xml` documents: service IDs/classes (including FQCN IDs), aliases, standard child `<factory class="…" method="…"/>` and `<factory service="…" method="…"/>` declarations, basic argument values or references, tags, decoration targets, and literal decoration priorities. Factory return types are not inferred. Factory and abstract declarations do not establish subscriber registration.
- `configuration_files` inventories PHP and YAML service configurations as unsupported static constructs and the supported XML service/configuration files. The analyzer does not execute PHP configuration or build a Symfony container.
- `subscribers` records classes implementing Symfony's `EventSubscriberInterface`, statically readable `getSubscribedEvents()` maps, and Symfony-shaped literal handler forms: a method string, a method/priority tuple, a named `method`/optional `priority` declaration, or a list of those forms. Malformed or dynamic shapes are unresolved and do not become subscription facts. `service_declarations` and `registration_declarations` separately link matching DI declarations and explicit `kernel.event_subscriber` tags or applicable autoconfiguration settings. These are source declarations, not proof of runtime registration or event execution.
- `configuration` contains fields from both `Resources/config/config.xml` and `src/Resources/config/config.xml`, including child `<name>`, literal type, labels, and default presence. Default values are deliberately omitted.
- `system_config_accesses` includes literal keys only for supported methods called through explicitly typed class properties, including promoted properties. Method-local variables and parameters are not treated as injected properties. Dynamic keys are unresolved, and first-class callable expressions are excluded.

Each structured record references a `fact_id`; every fact references exactly one validated evidence item. Evidence paths are relative to the target, use one-based source lines, and carry the digest of the scanner snapshot. Unresolved entries also point to indexed files and valid lines. `detection.coverage_complete` states whether the source pass was complete enough to make an absence finding.

## Safe parsing and limits

JSON is decoded from the indexed `composer.json` snapshot. Duplicate object keys follow JSON decoder last-value semantics, and evidence follows the last matching structural path and spans the complete property range. XML is parsed locally with network access disabled; DTD or entity declarations are rejected before parsing, including UTF-16/32 encodings. Foreign-namespace service elements are not treated as Symfony DI declarations. No XML schema, external entity, DTD, PHP configuration, target class, or container is loaded. Malformed declarations and unsupported dynamic constructs remain unresolved or are marked as unsupported inventory. Platform facts and unresolved records use the remaining configured output budgets; reaching either budget is shown by `coverage.platform_limit_issues` and makes analysis `PARTIAL`.

`analysis.stage` is `PLATFORM_ANALYSIS` unless platform analysis is disabled. `COMPLETE` means the supported static subset completed within scanner policy. `PARTIAL` means useful output has unresolved, malformed, unsupported declarations, incomplete source coverage, or an output cap. `coverage.platform_limit_issues` is zero or one and records whether a platform fact or unresolved output limit was reached. `NOT_ANALYZED` remains the no-source result and contains no facts, evidence, or unresolved entries. Runtime configuration values, actual dependency resolution, service instantiation, and event execution are outside this contract.

Contract versions are exact and accepted contracts are immutable. Consumers must select the schema matching `schema_version`; unknown versions are unsupported. Any future structural or semantic change requires a new contract version and schema.
