# ExtensionLens functional summary

> Static declarations and deterministic interpretations are separated from proposed manual QA checks. Nothing here confirms runtime behavior.

## Extension overview

- **Package:** `fixture/synthetic-integration`
- **Plugin class:** `Fixture\SyntheticIntegration\SyntheticIntegration`
- **Platform detection:** CONFIRMED
- **Declared dependencies:** `shopware/core: ^6.6 || ^6.7`
- **Declared compatibility:** `shopware/core: ^6.6 || ^6.7`
- Metadata sources: [F001] [F002] [F003] [F004]
- Declared constraints are not verified compatibility guarantees.

## Analysis coverage

- **Upstream analysis status:** PARTIAL
- **Overall QA report status:** PARTIAL
- **QA generation status:** PARTIAL
- **Stage:** SEMANTIC_ANALYSIS
- **Indexed files:** 13
- **Parsed PHP files:** 10
- **Coverage limits:** Indexed files=13, Parsed php files=10, Limit issues=0, Platform limit issues=0

## Areas with declared integrations

- Supported declarations were reported for: HTTP routing (4); Event-driven integrations (1); Console commands (1); Scheduled processing (2); Services and decoration (9); Configuration (1); Migrations (1); Data abstraction layer (2); Plugin lifecycle (1).
- A service declaration says `Fixture\SyntheticIntegration\CommandDecorator` decorates `Fixture\SyntheticIntegration\CommandFixture` [F005].
- A route declaration identifies `Fixture\SyntheticIntegration\Controller::show` at `/item` [F006].
- A subscriber declaration maps `fixture.synthetic.event` to `onFixtureEvent` [F007] [F008] [F009].
- A statically detected configuration access uses `FixtureSyntheticIntegration.config.enabled` via `get` [F010].

## Functional summary

Deterministic interpretations group direct source facts; they do not establish business outcomes or execution.

- **CLI command:** 1 observation — Declares CLI command fixture:inspect on `Fixture\SyntheticIntegration\CommandFixture`; declared execution method `Fixture\SyntheticIntegration\CommandFixture::execute`; description: Inspect the synthetic fixture. [F011] [F012]
- **Configuration access:** 1 observation — SystemConfigService::get() accesses the literal key FixtureSyntheticIntegration.config.enabled. [F010]
- **Data abstraction layer integration:** 2 observations — Entity definition `Fixture\SyntheticIntegration\Data\RecordDefinition` declares entity fixture_synthetic_record. Entity extension `Fixture\SyntheticIntegration\Data\RecordExtension` declares a relationship to definition `Fixture\SyntheticIntegration\Data\RecordDefinition`. [F013] [F014] [F015]
- **Database migration:** 1 observation — Migration `Fixture\SyntheticIntegration\Migration\Migration1700000000` declares update() and updateDestructive(). [F016]
- **Event-driven integration:** 1 observation — Declares event fixture.synthetic.event handled by `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber::onFixtureEvent`. [F007] [F008]
- **HTTP entry point:** 2 observations — Route on `Fixture\SyntheticIntegration\Controller::show` declares name fixture.synthetic.item and path /item with HTTP methods GET. Route on `Fixture\SyntheticIntegration\Controller::show` declares name fixture.synthetic.xml and path /fixture/synthetic with HTTP methods GET. [F017] [F006]
- **Plugin lifecycle:** 1 observation — Shopware plugin class `Fixture\SyntheticIntegration\SyntheticIntegration` declares lifecycle method install(). Directly visible calls: activate. [F018]
- **Scheduled processing:** 1 observation — Declares scheduled task fixture.synthetic.rebuild; default interval 600 seconds. [F019] [F020]
- **Service decoration:** 1 observation — Service `Fixture\SyntheticIntegration\CommandDecorator` decorates service `Fixture\SyntheticIntegration\CommandFixture`. [F005]
- Semantic status: PARTIAL; Status=PARTIAL.

### Evidence-backed component relationships
- **Established declaration links:**
  - Data abstraction layer extension to definition: `Fixture\SyntheticIntegration\Data\RecordExtension` → `Fixture\SyntheticIntegration\Data\RecordDefinition`; Entity extension declares its related definition. [F014]
  - Command method: `Fixture\SyntheticIntegration\CommandFixture` → `Fixture\SyntheticIntegration\CommandFixture::execute`; Command fixture:inspect declares this execution method. [F011] [F012]
  - Service decoration: `Fixture\SyntheticIntegration\CommandDecorator` → `Fixture\SyntheticIntegration\CommandFixture`; Service declaration names the decorated service. [F005]
  - Controller route: `Fixture\SyntheticIntegration\Controller::show` → `fixture.synthetic.item`; Controller method declares this route. [F006]
  - 3 additional records omitted by the summary presentation limit.

## Integration points

### HTTP routes and imports
- **Route declarations:**
  - Route declaration `fixture.synthetic.item` at `/item` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`; declared scope store-api; effective paths and runtime accessibility are not established. [F006]
  - Route declaration `fixture.synthetic.xml` at `/fixture/synthetic` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`; declared scope store-api; effective paths and runtime accessibility are not established. [F017]
  - Route declaration at `/fixture`; class defaults or handler ownership may be unresolved; declared scope store-api; effective paths and runtime accessibility are not established. [F021]
- **Route imports:**
  - Resource `../Controller/*.php` (attribute) [F022]
### Event declarations
- **Subscribers and event mappings:**
  - `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` declares `fixture.synthetic.event` → `onFixtureEvent` [F008]; registration declarations do not establish runtime registration. [F007] [F008] [F009]
### Services and decoration
- 2 additional service definitions are declared across XML; details and arguments are not expanded in this compact view. [F023] [F024]
- **Aliases, factories, tags and decorators:**
  - Service `Fixture\SyntheticIntegration\CommandDecorator` class `Fixture\SyntheticIntegration\CommandDecorator` decorates `Fixture\SyntheticIntegration\CommandFixture`; priority unknown; autowire=unknown, autoconfigure=unknown, abstract=no [F005]
  - Service `Fixture\SyntheticIntegration\CommandFixture` class `Fixture\SyntheticIntegration\CommandFixture`; tags console.command; autowire=unknown, autoconfigure=unknown, abstract=no [F025] [F011]
  - Service `Fixture\SyntheticIntegration\Data\RecordDefinition` class `Fixture\SyntheticIntegration\Data\RecordDefinition`; tags shopware.entity.definition; autowire=unknown, autoconfigure=unknown, abstract=no [F026] [F027]
  - Service `Fixture\SyntheticIntegration\Data\RecordExtension` class `Fixture\SyntheticIntegration\Data\RecordExtension`; tags shopware.entity.extension; autowire=unknown, autoconfigure=unknown, abstract=no [F028] [F029]
  - 3 additional records omitted by the summary presentation limit.
### Commands and scheduled processing
- **Commands:**
  - `fixture:inspect` → `Fixture\SyntheticIntegration\CommandFixture::execute`: Inspect the synthetic fixture [F011] [F012]
- **Scheduled tasks and handlers:**
  - Declared relationship `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `unknown handler`; runtime dispatch is not established. [F019] [F020] [F030]
  - Declared relationship `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`::`run`; runtime dispatch is not established. [F031] [F020]

## Configuration

- **Detected accesses:**
  - `FixtureSyntheticIntegration.config.enabled` via `get` [F010]

## Data model

- **Migrations:**
  - `Fixture\SyntheticIntegration\Migration\Migration1700000000` (timestamp 1700000000); update=yes, destructive update=yes; no database operation category was classified [F016]
- **DAL declarations and operations:**
  - Entity definition `Fixture\SyntheticIntegration\Data\RecordDefinition` declares entity `fixture_synthetic_record` [F013] [F026]
    - Field `label` / `label` (StringField) [F015]
  - Entity extension `Fixture\SyntheticIntegration\Data\RecordExtension` related to `Fixture\SyntheticIntegration\Data\RecordDefinition` [F014] [F029]

## Plugin lifecycle

- **Declared methods:**
  - `Fixture\SyntheticIntegration\SyntheticIntegration::install`; visible calls: activate [F018]

## Recommended checks

These are proposed manual checks, not executed tests or verified outcomes.

- **QA status:** PARTIAL
- **Generated / candidates / omitted:** 22 / 22 / 0
- **QA coverage:** Status=PARTIAL, Candidate count=22, Scenario count=22, Omitted count=0, Result kind=SCENARIOS_GENERATED
- **Configuration (1 checks):** System configuration access: FixtureSyntheticIntegration.config.enabled [Q001] [F010].
  - Verification objectives: What behavior is associated with this access path under controlled test values?
  - Shared prerequisites: Use staging and controlled non-sensitive synthetic values without assuming defaults.
  - Shared verification steps: Inspect the access path and its callers before changing a setting. | Compare observations under controlled values only when the relationship is established by separate source evidence.
  - Known limitations: A literal access does not establish the stored value or a behavior outcome.
- **Console command (1 checks):** Console command: fixture:inspect [Q002] [F011] [F012].
  - Verification objectives: Is the declared command registered with its stated name and supported handler?
  - Shared prerequisites: Use a disposable or staging installation with synthetic data; inspect the command before invoking it. | Do not invoke unreviewed commands in production.
  - Shared verification steps: Inspect registration, declared name, and supported handler information. | Only run the command in an isolated environment after reviewing all external and destructive effects.
  - Known limitations: The report does not execute the command or establish its runtime effects.
- **Data abstraction layer integration (1 checks):** ENTITY_EXTENSION: `Fixture\SyntheticIntegration\Data\RecordExtension` [Q003] [F014] [F029].
  - Verification objectives: Does the effective DAL definition include the declared extension relationship?
  - Shared prerequisites: Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - Shared verification steps: Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - Known limitations: Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.
- **Data abstraction layer integration (1 checks):** ENTITY_DEFINITION: fixture_synthetic_record [Q004] [F013] [F026] [F015].
  - Verification objectives: Does the isolated installation expose the declared entity and reported fields as expected by its effective DAL definition?
  - Shared prerequisites: Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - Shared verification steps: Inspect the declared entity definition and verify only its reported fields with synthetic records in an isolated installation.
  - Known limitations: Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.
- **Database migration (1 checks):** Migration: `Fixture\SyntheticIntegration\Migration\Migration1700000000` [Q005] [F016].
  - Verification objectives: What schema and migration-state changes, if any, occur in the disposable test database?
  - Shared prerequisites: Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first. | Never run destructive or unreviewed migration checks against production.
  - Shared verification steps: Inspect the migration identifier and supported operation categories. | In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - Known limitations: Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.
- **Event subscriber (1 checks):** Event subscription: fixture.synthetic.event [Q006] [F007] [F008].
  - Verification objectives: Does the test installation dispatch this event to the declared handler?
  - Shared prerequisites: Use an isolated test installation with a controlled event and synthetic data.
  - Shared verification steps: Review the declared handler and its side effects before dispatching the event. | Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - Known limitations: The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.
- **HTTP route (2 checks):** Route: fixture.synthetic.item; XML route: fixture.synthetic.xml [Q007] [Q008] [F017] [F006].
  - Verification objectives: Does the declared route resolve to `Fixture\SyntheticIntegration\Controller::show` with the recorded route metadata in the test installation?
  - Shared prerequisites: Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - Shared verification steps: In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration. | After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - Known limitations: A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.
- **HTTP route (1 checks):** Route import: ../Controller/\*.php [Q009] [F022].
  - Verification objectives: Does the effective route registry contain entries originating from this resource, and which paths and methods does it confirm?
  - Shared prerequisites: Use an isolated test installation with synthetic data.
  - Shared verification steps: Inspect whether the resource is loaded and inspect the effective route registry for its resolved entries. | After reviewing each resolved handler and its side effects, send requests only to exact registry-confirmed paths and HTTP methods; do not derive request targets from the import declaration.
  - Known limitations: Resource expansion and effective route registration are not established by this static declaration.
- **Plugin lifecycle (1 checks):** Lifecycle method: install [Q010] [F018].
  - Verification objectives: What state changes, if any, occur during this lifecycle transition in the disposable installation?
  - Shared prerequisites: Use a disposable installation only; lifecycle operations can alter persistent state. | Review all calls and external effects before triggering the lifecycle action.
  - Shared verification steps: Inspect the method and its directly visible calls. | In a disposable installation, observe the lifecycle transition only after a reviewer approves the action.
  - Known limitations: The declaration does not establish that the lifecycle action runs or what state it produces.
- **Scheduled task (1 checks):** Scheduled task handler: `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler::run()` [Q011] [F031] [F020].
  - Verification objectives: Does the isolated installation dispatch the declared task to `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler::run()` after its effects have been reviewed?
  - Shared prerequisites: Use a disposable isolated test installation with a controlled scheduler and synthetic data; keep production scheduling disabled.
  - Shared verification steps: Review the handler method and its side effects before any controlled dispatch. | Inspect the declared task-to-handler wiring; do not treat static wiring as proof of runtime dispatch.
  - Known limitations: The handler declaration does not establish runtime registration, scheduling, dispatch, or effects.
- **Scheduled task (1 checks):** Scheduled task: fixture.synthetic.rebuild [Q012] [F019] [F020] [F030].
  - Verification objectives: Does the isolated installation register this task and dispatch it to the statically related handler?
  - Shared prerequisites: Use a disposable isolated test installation with a controlled scheduler and synthetic data; keep production scheduling disabled.
  - Shared verification steps: Inspect the declared task name and interval, then verify the statically related handler declaration. | Only after reviewing handler side effects, test one controlled dispatch in the isolated installation.
  - Known limitations: Declared task-to-handler wiring does not establish runtime scheduling or dispatch.
- **Service declaration (9 checks):** SERVICE: `Fixture\SyntheticIntegration\CommandDecorator`; SERVICE: `Fixture\SyntheticIntegration\CommandFixture`; 7 additional titles summarized [Q013] [Q014] [Q015] [Q016] [Q017] [Q018] [Q019] [Q020] [Q021] [F032] [F028] [F033] [F026] [F009] [F031] [F034] [F027].
  - Verification objectives: How does the test container resolve this declared service relationship?
  - Shared prerequisites: Inspect the effective container only in a staging installation; do not change production service wiring.
  - Shared verification steps: Review the declaration, source format, and any alias or decoration target. | Compare the effective test container with the source declaration without assuming override order.
  - Known limitations: Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.
- **Unresolved declaration (1 checks):** Investigate unresolved DYNAMIC_DAL_ENTITY_NAME [Q022] Unresolved: [U001].
  - Verification objectives: What behavior, if any, does this unresolved declaration affect?
  - Shared prerequisites: Review the referenced source location in a development or staging checkout.
  - Shared verification steps: Identify the declaration and determine whether it affects registration, configuration, or execution. | Define any further manual check only after its meaning and side effects are understood.
  - Known limitations: The static analyzer did not resolve this declaration; no behavior is asserted.

## Unknowns and limitations

- **Unresolved declarations:** 1
- Dynamic DAL entity name: 1 unresolved declaration.
  - `src/Data/RecordExtension.php`:9 — Dynamic DAL entity name: DAL entity relationship is not a literal return value.
- Summary presentation omitted 6 finding or reference items due to its display limits.
- **Presentation coverage:** PARTIAL
- Static analysis does not verify runtime registration, effective configuration, database state, compatibility, or complete business logic.

## Evidence appendix

- [F001] `fact-0a95eca4f0d0566960c2a67107115f290a99bc5205a582fc5885ea62d40a2f86` / `ev-f7d29a2af0328c2e079c4cc99d94b8242f5e7aeb9e4ed614515c187290c59bd4` — `composer.json`:2.  [F002] `fact-226e2ac337725a889a47c1eadb84c647e2f33e9e97de539d3ca5e64b6f6f9a2f` / `ev-cb35df2dddf8282dd95f071f2303771021854b396ed84ad704ecbf604cc89978` — `composer.json`:5.  [F003] `fact-8c0d6ccf3ae23776a054cb9c8f3939a5ac7f36004eede0470ce3799af8092db3` / `ev-84f0be6197141b7b3ddb583d30a5ebd902a2f155e325ad7e2fafd6e8198f479b` — `composer.json`:3.
- [F004] `fact-d18b6531d6b2032095fb1009801816dcfd27d378ae4934c9fcdf9d9a381fcadb` / `ev-fa06ecf5391d12cd66c6f07468240d7f4ef23b8d92afef98bf489c3a9800fa99` — `composer.json`:8.  [F005] `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005` / `ev-5fa20a129cb630600328314d7de848a111bee78ececfa66952e16c58bcc0d1c6` — `src/Resources/config/services.xml`:24.  [F006] `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef` / `ev-479e5b68b2c8c871a9dcef01a8600739394b0cc7edcd69e64ee5a2820b7beebe` — `src/Controller/Controller.php`:12.
- [F007] `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938` / `ev-ea54aff47aa2a53f7edc73bc1e1e922d7a5b2c4a18ff1eab7665c0dce7af3428` — `src/Subscriber/FixtureSubscriber.php`:9–19.  [F008] `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a` / `ev-c35386e66bdb7a940a8666fd37dc985f9f5ea170d938950c78bdb70e887c11e3` — `src/Subscriber/FixtureSubscriber.php`:13.  [F009] `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916` / `ev-3e78d1540a75a83612213728f94d4bf13f72a405e7d50a5dabe21f78f4315448` — `src/Resources/config/services.xml`:21.
- [F010] `fact-d630f02d3cc91c515c29dc0054879837455a055f65753eb6ba656316db1703ee` / `ev-200861b56c7f51781a4472bab06aa445896b5aa790344fc4de7d96aa71252918` — `src/Subscriber/ConfigurationReader.php`:17.  [F011] `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243` / `ev-abff9da6d0b37e438cb3800e7651b956d2a6db4518f98bce32232ca8c5dbec82` — `src/Resources/config/services.xml`:6.  [F012] `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59` / `ev-8d317eb1cd1ba1d812dce0f3d2f80198460e8bad7602d1c2aefedc984aecc62d` — `src/Command.php`:12–19.
- [F013] `fact-5475d40939ff902460b1542a761e777666311b65b705505cf28cc90de9e42681` / `ev-bdd91ac6274e296c319fdd460b51b2fb392e74c1d4b5b8e2f8ae76d4476f586e` — `src/Data/RecordDefinition.php`:11–22.  [F014] `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad` / `ev-5bccd373f54d6f9a47b1769d8b990a5f042347391f5b977fc403f6bd88177a1c` — `src/Data/RecordExtension.php`:9–15.  [F015] `fact-f8ca58573d259c247bdcea50021d3fd7206914d05f5af82b7cfde5fc0b0ff1ba` / `ev-b9820c81840c84011474730bc09fef4f8ebb36ef278484f73c19d2b6167f582a` — `src/Data/RecordDefinition.php`:20.
- [F016] `fact-c7f64b4e0fb878c76135861d0a791627d400e2be434eb2557270d883a03827a1` / `ev-20caadd95b58db1728cdfccb77f0f04108753709ccb929c83b01213061e16c41` — `src/Migration/Migration1700000000.php`:10–29.  [F017] `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651` / `ev-97c321c4094e9e8a9083425d8410d48393d0ed8e8e45603e3b42fc877a780fd3` — `src/Resources/config/routes.xml`:1–8.  [F018] `fact-3c8393738aca4bfda2f794aa960094d143fba15040b62bd96b4bd4b60898057d` / `ev-217c1b68b4cf91e08399f09c8a23541bd5cf13bd088f246ae916de3412e3d8a5` — `src/SyntheticIntegration.php`:12–15.
- [F019] `fact-6e0a78b91ed3ec19e15a2b1728b0a3bcc6fdbc7139df0f1f9f481d66d627c422` / `ev-bb4bd3ba443f541177eb13de041dae1332d97f20e600cc226cfd03d2a7d3a11a` — `src/Scheduled/RebuildTask.php`:9–20.  [F020] `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf` / `ev-c927910d2901eb8d8b23a35b145b33c5637493e9c3527c167b5fd5b71b6348de` — `src/Scheduled/RebuildTaskHandler.php`:10–16.  [F021] `fact-a49add590857d04080f9db703cb90ec19ed1a383b1b4a2ffea3e0d23c79625de` / `ev-8176a8c489af5f493634610ae5fa0c618802175ee4c5b72ede56aef35ad72e77` — `src/Controller/Controller.php`:9.
- [F022] `fact-25aaf21d93e6ac2f261b1a309b921ef88c2bafff55f840e7d8140d6d5eff741f` / `ev-b89763425e55585af6e0727ed441b216e9aa2239d90a06f7d3f0c14ac1f50e84` — `src/Resources/config/routes.xml`:1–8.  [F023] `fact-9d98c62559f80afafc7b29198d74aed7a936cacfc81a35d132a1a31cfc4360e2` / `ev-ae6239a91e42d29007250852eafea9bad7802c50b4a4e9e74d30190d2d0a069e` — `src/Resources/config/services.xml`:4.  [F024] `fact-bde22ad0adf40b544ddbbfa1cfac5f7e1f2f2ac6d11de419db013f114923e51c` / `ev-1f6cf39d54a5679acead8db19dbf37eb5fc974a3e44751eff22869696b066edd` — `src/Resources/config/services.xml`:23.
- [F025] `fact-b06e74dea0ed4f6f2ad99097447a79fd9e99a54edf9bef9f099800a3c3012799` / `ev-460c8511491f64e3a3fad3f22c5a034322685bdaf8fb27882773a8a7ec6f3fef` — `src/Resources/config/services.xml`:5–6.  [F026] `fact-6377af18cbebf55cfe1da70e1d022b28cb6b221c5c5e0fae29f38db4b71dd052` / `ev-04a8c30e47c9e1ce3bec2d49bcb3e2847b0ea0c7cb106fdd4dac0bac9aef8bc1` — `src/Resources/config/services.xml`:15.  [F027] `fact-8d7b2c6b12c50b250b9ff7a7f432a233e63e7963acacaf9e2b1ba5dd8ec283a5` / `ev-3dbfac2a20149a43ee8465aa56a1b038e672ecd2eba3d9b46868f21d57ce9abd` — `src/Resources/config/services.xml`:14–15.
- [F028] `fact-47e3017fcc2ada07ab0ebcd8e1792fc444fc2cd01433f5433891a603776cbbac` / `ev-72d0699fb1fec577b04638d22e7e434cb0bb7cf1d1739597f3fad3433d055cbe` — `src/Resources/config/services.xml`:17–18.  [F029] `fact-eb8a33e1f317cd5bd0fe5721fcc3837e5d3e798e96f0fbd26f568af5650c33fb` / `ev-a6bef2aaaf682a064d5e5a95005173b0d319c3b6671a88dcc28a40cd021190f6` — `src/Resources/config/services.xml`:18.  [F030] `fact-e844c8377a58e506c54aaece9934f1f6569007cb87286ca7cbfabac2b9d81352` / `ev-7240174f21d161f9ee8d1af9d4cb3191603dd5e4f037d4ed755ef77d06059255` — `src/Resources/config/services.xml`:9.
- [F031] `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39` / `ev-b0ebec8199e3b3f5c92d3f61116b7a74c99db04b1d45b4d54672c1e5fa94aa86` — `src/Resources/config/services.xml`:12.  [F032] `fact-2bce75e963beb7a4e33facbdb460f9cc72988dfddb99957ce7491c160fddd6d1` / `ev-bc6d3ea9f62f0f3bcae2659a50bb3214c5b2d9475f9283b40b9be7d2bdb39207` — `src/Resources/config/services.xml`:11–12.  [F033] `fact-5be3fcba21b4540f4c4f91133bb435b871334065ae3110448fa59b017a75b26c` / `ev-af28067b9a431a39f280c7ed05e4672192b7b46f71490397b3a7b65b273a6ea8` — `src/Resources/config/services.xml`:8–9.
- [F034] `fact-89f4e9034e6d6d8888ac3e12a496296e4386f7c97a671efb6a7122ab5310d5db` / `ev-b81be6bb4e36de3eb13e750f201b74ab5f64a9c9431d1344b5c9b53dfaba918b` — `src/Resources/config/services.xml`:20–21.
- 7 direct fact references were omitted by the summary reference limits.
- [Q001] QA scenario `qa-4badf6f2e11cc002c6f0ebfb79cbe861`; [Q002] QA scenario `qa-d85fc638b38da2c8836cee8f603db43a`; [Q003] QA scenario `qa-ba4a7df6ec43fe22daac310fb01e5e8e`; [Q004] QA scenario `qa-bdcf327c8c0a22e342be728a217a21f6`; [Q005] QA scenario `qa-34b07ba91cca7750768448f1b80b3330`; [Q006] QA scenario `qa-b405702045b8fcdc8b4fef748b9aeae4`; [Q007] QA scenario `qa-28bc29e71d75eb81f78770cfa0b19aed`; [Q008] QA scenario `qa-6507198627ec866584b554a8285cd30b`; each resolves to its original report identifier.
- [Q009] QA scenario `qa-9bac25683b35f5af8f2b6c2c1eb95e14`; [Q010] QA scenario `qa-95f2397cc12f654687fb4f36456a8367`; [Q011] QA scenario `qa-26bc27348b63816e95caf9929a7cd804`; [Q012] QA scenario `qa-fbb78de633e099c26ff61e2488f61205`; [Q013] QA scenario `qa-94d8345f8a4ec2cb65386aa8dc00fec6`; [Q014] QA scenario `qa-74dbbdaf2f50a652b279230d2dd31ae8`; [Q015] QA scenario `qa-5101cb4faf3d0c8557b52be73710dcb8`; [Q016] QA scenario `qa-ef21cd1e1e8b20b5d58414a287607e7c`; each resolves to its original report identifier.
- [Q017] QA scenario `qa-14a73b410da934d9ff549bd5ee3f9999`; [Q018] QA scenario `qa-d23e42c39b0e709a17953ffd6e2c0f78`; [Q019] QA scenario `qa-8e61f8f9dd2d7587bcd0df8ed74829bd`; [Q020] QA scenario `qa-47a8bcc879d0dcd9d998bd47b65305ab`; [Q021] QA scenario `qa-1ee1d0ece48770a199696ee251cf2a11`; [Q022] QA scenario `qa-f536e753817e6f89547d07df0903ba7c`; each resolves to its original report identifier.
- Unresolved locators: [U001] `unresolved-8ee0ca67048e8a66a5341fd1` — `src/Data/RecordExtension.php`:9 (Dynamic DAL entity name).

