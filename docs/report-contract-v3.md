# JSON Report Contract 3.0.0

Contract 3.0.0 adds platform interpretation to the source report. Contracts 1.0.0 and 2.0.0 and their schemas remain unchanged. The Draft 2020-12 schema is `docs/schemas/report-v3.schema.json`.

The CLI accepts `--platform=auto` (default), `--platform=shopware`, or `--platform=none`. `auto` reports Shopware findings when at least one Shopware indicator is present. `shopware` runs the adapter even when indicators are incomplete or absent. `none` returns source-index findings without platform interpretation.

## Platform detection

Detection uses only verifiable source declarations: Composer package type, `extra.shopware-plugin-class`, a `shopware/core` dependency constraint, and PHP inheritance from `Shopware\Core\Framework\Plugin`. `CONFIRMED` requires the declared plugin class to be present and extend the Shopware base class, together with the Composer plugin type and class declaration. `INCOMPLETE` means some but not all required markers are present. `ABSENT` means no supported Shopware marker was found. `NOT_REQUESTED` applies to `--platform=none`.

Even `CONFIRMED` describes declarations. It does not assert that the plugin installs, runs, or is compatible with a particular Shopware runtime.

## Static platform data

- `plugin_metadata` includes Composer package name, declared version, declared plugin class, the literal `shopware/core` constraint, dependencies, and available labels. Missing values remain `null` or empty maps.
- `services` contains supported literal elements from `services.xml`: service ID/class, basic argument values or references, tags, decoration target, and literal decoration priority.
- `configuration_files` inventories `services.php` and `services.yaml`/`services.yml` as unsupported static constructs and includes the supported XML service/configuration files. The analyzer does not execute PHP configuration or build a Symfony container.
- `subscribers` records classes that implement Shopware's `EventSubscriberInterface`, statically readable `getSubscribedEvents()` map entries, literal handlers and priorities, and matching `services.xml` registration. Declaration, service registration, and event execution are separate facts.
- `configuration` contains fields from `Resources/config/config.xml`, including type, labels, and whether a default is declared. `default_value` is source text, not an effective runtime value.
- `system_config_accesses` includes literal keys only when the receiving variable/property has an explicit `SystemConfigService` type. Dynamic keys are unresolved.

Each structured record references a `fact_id`; every fact references exactly one validated evidence item. Evidence paths are relative to the target, use one-based source lines, and carry the digest of the scanner snapshot. Unresolved entries also point to indexed files and valid lines.

## Safe parsing and limits

JSON is decoded from the indexed `composer.json` snapshot. XML is parsed locally with network access disabled; documents containing DTD or entity declarations are rejected before parsing. No XML schema, external entity, DTD, PHP configuration, target class, or container is loaded. Malformed declarations and unsupported dynamic constructs remain unresolved or are marked as unsupported inventory.

`analysis.stage` is `PLATFORM_ANALYSIS` unless platform analysis is disabled. `COMPLETE` means the supported static subset completed within scanner policy. `PARTIAL` means useful output has unresolved, malformed, or unsupported declarations or source scan limitations. `NOT_ANALYZED` remains the no-source result and contains no facts, evidence, or unresolved entries. Runtime configuration values, actual dependency resolution, service instantiation, and event execution are outside this contract.

Contract versions are exact. Consumers must select the schema matching `schema_version`; unknown versions are unsupported.
