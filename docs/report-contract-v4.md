# JSON Report Contract 4.0.0

Contract 4.0.0 extends source analysis with a supported static subset of Shopware and Symfony integration declarations. Contracts and schemas 1.0.0, 2.0.0, and 3.0.0 remain byte-for-byte unchanged. The Draft 2020-12 schema is `docs/schemas/report-v4.schema.json`.

`analysis.stage` is `SOURCE_INDEX` for `--platform=none` and `SHOPWARE_INTEGRATION_ANALYSIS` for selected platform analysis. `COMPLETE` means all scanned declarations in the implemented static subset were handled. It does not claim that runtime behavior or business logic is fully understood. `PARTIAL` is used when parsing fails, a declaration is unsupported or dynamic, coverage is incomplete, or a shared output budget is reached. `NOT_ANALYZED` reports contain no facts, evidence, or unresolved records.

## Evidence and service declarations

Every structured finding has a `fact_id` referring to a `facts[].id`; the fact refers to an evidence item with the indexed relative path, source digest, and a valid range. XML/YAML declarations use the complete file range where exact line attribution is not available. No complete source files or SQL statements are placed in reports.

`platform.services[]` normalizes XML, YAML, and PHP service declarations. It includes source `kind` (`SERVICE`, `ALIAS`, or `FACTORY`), ID, class/alias/factory fields, simple arguments, tags, decoration data, autowire/autoconfigure literals, `source_format`, and `declaration_origin`. Records describe source declarations, not the effective compiled container. Cross-file override order, imports, resource expansion, runtime instantiation, and factory return types are not inferred. YAML supports literal IDs/classes, aliases, scalar arguments and service references, tags, decoration, `_defaults`, and literal booleans. PHP supports direct literal calls in a returned `ContainerConfigurator` closure. XML, YAML, and PHP use shared source and output limits.

## Integration point records

- `platform.routes[]` reports literal Symfony Route attributes and literal Symfony routing XML route declarations: controller/method when present, name, path, methods, explicit `_routeScope`, and evidence. `platform.route_imports[]` records literal XML import declarations without expanding them. Routes are declarations, not effective or accessible runtime routes. Only explicit scope is reported.
- `platform.commands[]` reports Shopware/Symfony command subclasses with literal `AsCommand`, `configure()->setName()/setDescription()` or `console.command` service tag values. `handler` is the declared `execute` or `__invoke` method when identified. Service tag evidence is separate from the command class fact.
- `platform.scheduled_tasks[]` reports `ScheduledTask` subclasses with literal `getTaskName()` and `getDefaultInterval()` returns and their handler class names. `platform.scheduled_task_handlers[]` keeps each static task-to-handler link, the declared `run()` method when present, Messenger tag evidence, and its own fact/evidence. A missing `run()` method remains null and unresolved; other method names are not inferred. Links use an `AsMessageHandler(handles: Task::class)` attribute or literal `messenger.message_handler` service tag. The task service tag is `shopware.scheduled.task`; scheduled task service tag evidence is separate. Nothing claims actual dispatch or scheduling.
- `platform.migrations[]` reports `MigrationStep` subclasses, literal creation timestamps, presence of `update()` and `updateDestructive()`, and database operation categories. Operation categories are emitted only for recognized calls on an explicitly typed Doctrine DBAL connection and literal SQL/API operations. SQL text is omitted; migrations are not executed and database state is not inferred.
- `platform.dal[]` reports `EntityDefinition`, `EntityExtension`, and repository operation records. Entity names and extension-to-definition class relationships require direct literal returns. Field records are restricted to recognized direct `new ...Field(...)` constructors with literal names. Repository operation records require a property explicitly typed as Shopware `EntityRepository`; variable names alone are not evidence. This is not a complete DAL schema or interprocedural data-flow analysis.
- `platform.lifecycle[]` reports declared overrides of `install`, `postInstall`, `update`, `postUpdate`, `activate`, `deactivate`, and `uninstall` on directly recognized Shopware plugin subclasses, with directly visible method-call names. It does not claim lifecycle execution.

Unsupported or ambiguous declarations are represented in `unresolved` and affect `analysis.status`. The supported subset intentionally does not evaluate configuration code, execute handlers, build a Symfony container, query a database, fetch remote resources, or load Shopware runtime packages.

## EL-004B-FIX-001 hardening semantics

- Unknown service booleans are null. Repeated service declarations and tags remain separate source records; the report does not select an effective override.
- Parent/resource declarations, unsupported factories, and ambiguous service declarations do not establish subscriber registration. Referenced service-tag and registration facts must resolve to their declaration evidence.
- PHP service configuration accepts only a direct returned ContainerConfigurator closure with one typed parameter. Unknown assignments and unsupported control flow invalidate variable bindings. First-class callables are not invocations, and Symfony service helpers require canonical resolved names.
- Class-level route declarations may have null path and method while still carrying explicit route defaults. They and method-level declarations have separate facts and evidence. Dynamic route values are unresolved.
- Migration operation categories require direct calls on an explicitly typed DBAL connection parameter or property. Calls inside nested closures, first-class callables, dynamic SQL, and unrelated same-named properties do not count as executed operations.
- DAL field records are limited to resolved Shopware Field classes directly declared in defineFields() or extendFields(); storage and property names are separate nullable values.
- Report v3 serialization rejects any result containing advanced findings. Contract 4.0.0 and its schema are accepted and frozen; structural or semantic changes require a new contract version.

## EL-004B-FIX-002 integrity semantics

- An omitted PHP service `class` argument can use an FQCN service ID as the class. An explicit but dynamic, unpacked, or ambiguous `class` argument cannot; the normalized class is null and that declaration cannot establish class-specific registration. Explicit dynamic PHP or YAML `autowire` and `autoconfigure` settings clear inherited static values and remain null.
- Service tag facts remain attached to their source declarations. Class-specific integration relationships use only a uniquely identified, concrete service declaration with a statically known class; abstract, factory, or unresolved-class declarations do not establish such relationships.
- Symfony 7.4 `Route` positional arguments follow its constructor: `methods` is position 6 and `schemes` is position 7. `AsMessageHandler::handles` is position 2. Named arguments are matched by parameter name. Dynamic values, unpacking, ambiguous array keys, and unsupported defaults remain unresolved and lower coverage.
- Reassignment of a typed local DBAL connection parameter invalidates operation attribution for that method. SQL is categorized only when its `sql` argument is a statically known literal; unpacked or ambiguous arguments remain unresolved.

## Accepted contract boundary

Contract 4.0.0 and `docs/schemas/report-v4.schema.json` are accepted. Their structure, field meanings, and accepted payloads must not be changed in place. Future structural or semantic changes require a new versioned contract and schema.
