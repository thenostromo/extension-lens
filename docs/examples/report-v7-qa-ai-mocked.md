<!-- Mocked fake-provider output; no real AI request. -->

# ExtensionLens report

## Extension overview

- **Package:** fixture/synthetic\-integration
- **Target:** fixtures/shopware/SyntheticIntegration
- **Plugin class:** Fixture\\SyntheticIntegration\\SyntheticIntegration
- **Platform detection:** CONFIRMED
- **Detection indicators:** COMPOSER\_PLUGIN\_TYPE, COMPOSER\_PLUGIN\_CLASS, SHOPWARE\_CORE\_DEPENDENCY, SHOPWARE\_PLUGIN\_INHERITANCE
- **Dependencies:** shopware/core: ^6\.6 \|\| ^6\.7
- **Declared compatibility:** shopware/core: ^6\.6 \|\| ^6\.7
- Metadata evidence: [F001] [F002] [F003] [F004]
- Detection evidence: [F005] [F006] [F007] [F008]
- Declared compatibility is not a verified compatibility guarantee.

## Analysis summary

- **Status:** PARTIAL
- **Stage:** AI\_SEMANTIC\_ANALYSIS
- **Indexed files:** 13
- **Parsed PHP files:** 10
- **Coverage:** visited\_entries=21, indexed\_files=13, indexed\_bytes=6609, php\_files=10, parsed\_php\_files=10, parse\_error\_php\_files=0, excluded\_entries=0, limit\_issues=0, facts=110, unresolved\_references=1, platform\_facts=38, platform\_unresolved=1, configuration\_files=1, platform\_limit\_issues=0
- **Unresolved declarations:** 1
- **Analysis message:** AI context or upstream analysis was partial; validated upstream findings are preserved\.
- **Platform analysis:** Auto detection selected the Shopware analyzer\.

## Functional capabilities

These are deterministic semantic observations derived from direct facts; they are not direct source facts.

- **Semantic coverage:** PARTIAL; capabilities=11, relationships=7, limit reached=no.
- **Semantic limitations:** The v4 source or platform report is PARTIAL because of incomplete or unsupported analysis input\..
- **DATABASE\_MIGRATION: Database migration** — Migration Fixture\\SyntheticIntegration\\Migration\\Migration1700000000 declares update\(\) and updateDestructive\(\)\. [F009]
- **SERVICE\_DECORATION: Service decoration** — Service Fixture\\SyntheticIntegration\\CommandDecorator decorates service Fixture\\SyntheticIntegration\\CommandFixture\. [F010]
- **HTTP\_ENTRY\_POINT: HTTP entry point** — Route on Fixture\\SyntheticIntegration\\Controller::show declares name fixture\.synthetic\.item and path /item with HTTP methods GET\. [F011]
- **DAL\_INTEGRATION: Data abstraction layer integration** — Entity definition Fixture\\SyntheticIntegration\\Data\\RecordDefinition declares entity fixture\_synthetic\_record\. [F012] [F013]
- **DAL\_INTEGRATION: Data abstraction layer integration** — Entity extension Fixture\\SyntheticIntegration\\Data\\RecordExtension declares a relationship to definition Fixture\\SyntheticIntegration\\Data\\RecordDefinition\. [F014]
- **EVENT\_DRIVEN\_INTEGRATION: Event\-driven integration** — Declares event fixture\.synthetic\.event handled by Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber::onFixtureEvent\. [F015] [F016]
- **SCHEDULED\_PROCESSING: Scheduled processing** — Declares scheduled task fixture\.synthetic\.rebuild; default interval 600 seconds\. [F017] [F018] Limitations: A declaration does not establish that the task is scheduled or dispatched at runtime\..
- **PLUGIN\_LIFECYCLE: Plugin lifecycle hook** — Shopware plugin class Fixture\\SyntheticIntegration\\SyntheticIntegration declares lifecycle method install\(\)\. Directly visible calls: activate\. [F019]
- **HTTP\_ENTRY\_POINT: HTTP entry point** — Route on Fixture\\SyntheticIntegration\\Controller::show declares name fixture\.synthetic\.xml and path /fixture/synthetic with HTTP methods GET\. [F020]
- **CLI\_COMMAND: CLI command** — Declares CLI command fixture:inspect on Fixture\\SyntheticIntegration\\CommandFixture; declared execution method Fixture\\SyntheticIntegration\\CommandFixture::execute; description: Inspect the synthetic fixture\. [F021] [F022]
- **CONFIGURATION\_ACCESS: Configuration access** — SystemConfigService::get\(\) accesses the literal key FixtureSyntheticIntegration\.config\.enabled\. [F023]

## Integration points

### HTTP routes and imports

- Route declaration `fixture.synthetic.item` at `/item` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`. Scope: store\-api. [F011]
- Route declaration `fixture.synthetic.xml` at `/fixture/synthetic` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`. Scope: store\-api. [F020]
- Class-level route declaration on `Fixture\SyntheticIntegration\Controller` with path `/fixture`, scope store\-api; class-level route declarations are not standalone endpoints. [F024]
- Route import declares resource `../Controller/*.php` (attribute). [F025]

### Event subscribers

- Subscriber `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` declares `fixture.synthetic.event` → `onFixtureEvent`. Registration evidence is static and does not establish runtime registration. [F015] [F016] [F026]

### Console commands

- Command `fixture:inspect` declares method `Fixture\SyntheticIntegration\CommandFixture::execute`: Inspect the synthetic fixture. [F021] [F022]

### Scheduled tasks and handlers

- Task `fixture.synthetic.rebuild` declares an interval of 600 seconds; declared handlers: Fixture\\SyntheticIntegration\\Scheduled\\RebuildTaskHandler. [F017] [F018] [F027]
- Handler relationship: `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`::`run`. [F028] [F018]

### Services, aliases, factories and decoration

- SERVICE `Fixture\SyntheticIntegration\CommandDecorator` class `Fixture\SyntheticIntegration\CommandDecorator` decorates `Fixture\SyntheticIntegration\CommandFixture`; decoration priority unknown; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F010]
- SERVICE `Fixture\SyntheticIntegration\CommandFixture` class `Fixture\SyntheticIntegration\CommandFixture`; tags: console\.command; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F029] [F021]
- SERVICE `Fixture\SyntheticIntegration\Controller` class `Fixture\SyntheticIntegration\Controller`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F030]
- SERVICE `Fixture\SyntheticIntegration\Data\RecordDefinition` class `Fixture\SyntheticIntegration\Data\RecordDefinition`; tags: shopware\.entity\.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F031] [F032]
- SERVICE `Fixture\SyntheticIntegration\Data\RecordExtension` class `Fixture\SyntheticIntegration\Data\RecordExtension`; tags: shopware\.entity\.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F033] [F034]
- SERVICE `Fixture\SyntheticIntegration\Scheduled\RebuildTask` class `Fixture\SyntheticIntegration\Scheduled\RebuildTask`; tags: shopware\.scheduled\.task; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F035] [F027]
- SERVICE `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler` class `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`; tags: messenger\.message\_handler; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F036] [F028]
- SERVICE `Fixture\SyntheticIntegration\Subscriber\ConfigurationReader` class `Fixture\SyntheticIntegration\Subscriber\ConfigurationReader`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F037]
- SERVICE `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` class `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber`; tags: kernel\.event\_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F026] [F038]

### Configuration declarations and access

- System configuration `FixtureSyntheticIntegration.config.enabled` accessed with `get`. [F023]
- Configuration file `src/Resources/config/services.xml` (XML) has inventory status SUPPORTED\_STATIC\_SUBSET.

### Migrations

- Migration `Fixture\SyntheticIntegration\Migration\Migration1700000000` has timestamp 1700000000. Declares update=yes, updateDestructive=yes. No database operation category was statically classified. [F009]

### Data Abstraction Layer

- ENTITY\_DEFINITION `Fixture\SyntheticIntegration\Data\RecordDefinition` declares entity `fixture_synthetic_record`; field storage `label`, property `label` (StringField). [F012] [F031] [F013]
- ENTITY\_EXTENSION `Fixture\SyntheticIntegration\Data\RecordExtension` related to `Fixture\SyntheticIntegration\Data\RecordDefinition`. [F014] [F034]

### Plugin lifecycle

- Plugin lifecycle method `Fixture\SyntheticIntegration\SyntheticIntegration::install` contains visible calls: activate. [F019]


## Component relationships

- DAL\_EXTENSION\_DEFINITION: `Fixture\SyntheticIntegration\Data\RecordExtension` → `Fixture\SyntheticIntegration\Data\RecordDefinition` — Entity extension declares its related definition\. [F014] Limitations: This records a static declaration and does not establish runtime execution\..
- COMMAND\_METHOD: `Fixture\SyntheticIntegration\CommandFixture` → `Fixture\SyntheticIntegration\CommandFixture::execute` — Command fixture:inspect declares this execution method\. [F021] [F022] Limitations: This records a static declaration and does not establish runtime execution\..
- SERVICE\_DECORATION: `Fixture\SyntheticIntegration\CommandDecorator` → `Fixture\SyntheticIntegration\CommandFixture` — Service declaration names the decorated service\. [F010] Limitations: This records a static declaration and does not establish runtime execution\..
- CONTROLLER\_ROUTE: `Fixture\SyntheticIntegration\Controller::show` → `fixture.synthetic.item` — Controller method declares this route\. [F011] Limitations: This records a static declaration and does not establish runtime execution\..
- SUBSCRIBER\_HANDLER: `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` → `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber::onFixtureEvent` — Declares event fixture\.synthetic\.event on this handler method\. [F015] [F016] Limitations: This records a static declaration and does not establish runtime execution\..
- SCHEDULED\_TASK\_HANDLER: `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler::run` — A static task\-to\-handler declaration identifies this handler method\. [F028] [F018] Limitations: This records a static declaration and does not establish runtime execution\..
- CONTROLLER\_ROUTE: `Fixture\SyntheticIntegration\Controller::show` → `fixture.synthetic.xml` — Controller method declares this route\. [F020] Limitations: This records a static declaration and does not establish runtime execution\..

## Unresolved declarations

- **DYNAMIC\_DAL\_ENTITY\_NAME** — DAL entity relationship is not a literal return value\. (`src/Data/RecordExtension.php`:9; DYNAMIC)

## AI interpretation

### AI analysis summary

- **Provider:** mocked
- **Model:** fixture\-mock\-v1
- This is mocked provider output generated for testing or documentation; it is not a real provider response.
- **Overall analysis status:** PARTIAL
- **Upstream analysis status:** PARTIAL
- **AI interpretation status:** PARTIAL
- **Transmission authorized:** yes
- **Provider request attempted:** yes
- **Context mode:** facts\-only
- **Selected facts:** 24
- **Selected source excerpts:** 0
- **Context bytes:** 9878
- **Context SHA\-256:** 75c2de9c8643ee58c54aeeeb568c9d112dc37f4e41dfc516b2633a3b115c590e
- **Context truncated:** yes
- **Context limitations:** Fact context was truncated by the configured total request size limit\.; Deterministic semantic records were truncated to stay within the configured request size\.; No source excerpts are included in facts\-only context\..
- **AI limitations:** Fact context was truncated by the configured total request size limit\.; Deterministic semantic records were truncated to stay within the configured request size\.; No source excerpts are included in facts\-only context\..

### AI functional interpretation

Provider-generated interpretation of selected static evidence; it is distinct from direct facts and deterministic semantic observations.

#### Business conditions

- **Mocked synthetic business condition** — Mock interpretation: the fixture contains a statically visible business condition declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Component interactions

- **Mocked synthetic component interaction** — Mock interpretation: the fixture contains a statically visible component interaction declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Configuration dependencies

- **Mocked synthetic configuration dependency** — Mock interpretation: the fixture contains a statically visible configuration dependency declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Data reads and writes

- **Mocked synthetic data read write** — Mock interpretation: the fixture contains a statically visible data read write declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### External integrations

- **Mocked synthetic external integration** — Mock interpretation: the fixture contains a statically visible external integration declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Functional areas

- **Mocked synthetic functional area** — Mock interpretation: the fixture contains a statically visible functional area declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Purpose

- **Mocked synthetic purpose** — Mock interpretation: the fixture contains a statically visible purpose declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

#### Workflows

- **Mocked synthetic workflow** — Mock interpretation: the fixture contains a statically visible workflow declaration; this describes fixture declarations only\. [F039] [F040] Limitations: Mocked provider output; not a verified business outcome\..

### AI unknowns

- **Which declared handlers execute for a given installation?** — The fixture and static records do not establish runtime dispatch\. [F039] [F040]

AI interpretations may be incomplete or incorrect. Valid references identify supplied material but do not independently establish correctness; truncation can omit relevant declarations. Runtime behavior, database state, effective configuration, and business outcomes are not verified.


## Recommended QA checks

These are evidence-backed manual recommendations. They are not executed tests or verified results.

- **QA generation status:** PARTIAL
- **QA coverage:** PARTIAL
- **Scenario count:** 23
- **Omitted scenarios:** 0
- **Coverage interpretation:** SCENARIOS\_GENERATED
- Limitation: Upstream analysis is PARTIAL; findings outside its supported coverage may be absent\.
### CONFIGURATION

- **System configuration access: get** — A literal SystemConfigService access is present in source\. Statically reported details: path=src/Subscriber/ConfigurationReader\.php; key=FixtureSyntheticIntegration\.config\.enabled; method=get\. [F023]
  - **What to verify:** Does the application read the declared configuration key through the expected path?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, compare behavior under controlled values without assuming a default\.
  - **Unknown:** Static access does not establish the stored value or a behavior outcome\.

### CONSOLE COMMAND

- **Console command declarations: fixture:inspect** — A console command declaration is present in source\. Statically reported details: name=fixture:inspect; handler=execute; class=Fixture\\SyntheticIntegration\\CommandFixture\. [F021] [F022]
  - **What to verify:** Is the command registered with its declared name and handler?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use a disposable or staging installation and synthetic data\.
  - **Suggested check:** Inspect command registration before invoking it; avoid production side effects\.
  - **Unknown:** The report does not execute the command or establish its runtime effects\.

### DAL INTEGRATION

- **DAL declarations: Fixture\\SyntheticIntegration\\Data\\RecordDefinition** — A DAL definition, extension, field, or repository operation is declared in source\. Statically reported details: entity\_name=fixture\_synthetic\_record; kind=ENTITY\_DEFINITION; class=Fixture\\SyntheticIntegration\\Data\\RecordDefinition\. [F012] [F031] [F013]
  - **What to verify:** Do the declared fields and repository operations behave as expected for synthetic records?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use a disposable or staging installation with synthetic records\.
  - **Unknown:** The report does not reconstruct the complete DAL schema or observe data state\.

- **DAL declarations: Fixture\\SyntheticIntegration\\Data\\RecordExtension** — A DAL definition, extension, field, or repository operation is declared in source\. Statically reported details: kind=ENTITY\_EXTENSION; class=Fixture\\SyntheticIntegration\\Data\\RecordExtension\. [F014] [F034]
  - **What to verify:** Do the declared fields and repository operations behave as expected for synthetic records?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use a disposable or staging installation with synthetic records\.
  - **Unknown:** The report does not reconstruct the complete DAL schema or observe data state\.

### DATABASE MIGRATION

- **Database migration declarations: Fixture\\SyntheticIntegration\\Migration\\Migration1700000000** — A migration class and lifecycle methods are declared in source\. Statically reported details: creation\_timestamp=1700000000; class=Fixture\\SyntheticIntegration\\Migration\\Migration1700000000\. [F009]
  - **What to verify:** Does the migration behave as expected against a disposable database?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use a disposable database and backup\-free synthetic data only\.
  - **Suggested check:** Inspect migration state before and after a controlled test; never run destructive migration checks in production\.
  - **Unknown:** The report does not inspect database state or execute migration code\.

### EVENT SUBSCRIBER

- **Event subscription: fixture\.synthetic\.event: Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber** — The subscriber declares fixture\.synthetic\.event on handler Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber::onFixtureEvent\. Statically reported details: path=src/Subscriber/FixtureSubscriber\.php; class=Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber\. [F016]
  - **What to verify:** Does the declared handler receive the event when the platform dispatches fixture\.synthetic\.event?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, dispatch or trigger the declared event with synthetic data and observe the declared handler boundary\.
  - **Unknown:** Static subscription does not establish runtime dispatch or handler effects\.

### HTTP ROUTE

- **HTTP route declarations** — A route declaration is present in the static report\. Statically reported details: path=/fixture; scope=store\-api\. [F024]
  - **What to verify:** Is the declared route registered and reachable under the expected platform configuration?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Verify route registration and accessibility in a staging installation\.
  - **Suggested check:** Exercise only the declared path and methods with synthetic data\.
  - **Unknown:** Static declarations do not establish an effective route or runtime accessibility\.

- **HTTP route declarations: fixture\.synthetic\.item** — A route declaration is present in the static report\. Statically reported details: path=/item; name=fixture\.synthetic\.item; methods=GET; scope=store\-api; method=show\. [F011]
  - **What to verify:** Is the declared route registered and reachable under the expected platform configuration?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Verify route registration and accessibility in a staging installation\.
  - **Suggested check:** Exercise only the declared path and methods with synthetic data\.
  - **Unknown:** Static declarations do not establish an effective route or runtime accessibility\.

- **HTTP route declarations: fixture\.synthetic\.xml** — A route declaration is present in the static report\. Statically reported details: path=/fixture/synthetic; name=fixture\.synthetic\.xml; methods=GET; scope=store\-api; method=show\. [F020]
  - **What to verify:** Is the declared route registered and reachable under the expected platform configuration?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Verify route registration and accessibility in a staging installation\.
  - **Suggested check:** Exercise only the declared path and methods with synthetic data\.
  - **Unknown:** Static declarations do not establish an effective route or runtime accessibility\.

- **Route import declarations** — A route import declaration is present in the static report\. [F025]
  - **What to verify:** Does the platform load the declared route resource as expected?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect the effective route import and resulting route list\.
  - **Unknown:** The imported resource is not resolved by this report\.

### PLUGIN LIFECYCLE

- **Plugin lifecycle declarations: Fixture\\SyntheticIntegration\\SyntheticIntegration** — A plugin lifecycle method is declared in source\. Statically reported details: method=install; class=Fixture\\SyntheticIntegration\\SyntheticIntegration\. [F019]
  - **What to verify:** Does the lifecycle hook complete with the expected state in a disposable installation?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use a disposable installation only; lifecycle operations may alter persistent state\.
  - **Unknown:** A method declaration does not establish that the lifecycle action has run\.

### SCHEDULED TASK

- **Scheduled task declarations: fixture\.synthetic\.rebuild** — A scheduled task declaration is present in source\. Statically reported details: technical\_name=fixture\.synthetic\.rebuild; default\_interval\_seconds=600; task\_class=Fixture\\SyntheticIntegration\\Scheduled\\RebuildTask; handler\_classes=Fixture\\SyntheticIntegration\\Scheduled\\RebuildTaskHandler\. [F017] [F018] [F027]
  - **What to verify:** Does the platform register the declared task and dispatch its supported handler?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use staging with a controlled scheduler and synthetic data\.
  - **Suggested check:** Verify registration, interval configuration, and handler dispatch without enabling production scheduling\.
  - **Unknown:** A declaration does not establish that the task is scheduled or executed\.

- **Scheduled task handler declarations: Fixture\\SyntheticIntegration\\Scheduled\\RebuildTask** — A task\-to\-handler declaration is present in source\. Statically reported details: method=run; task\_class=Fixture\\SyntheticIntegration\\Scheduled\\RebuildTask\. [F028] [F018]
  - **What to verify:** Does the task dispatch to the declared handler method?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** Use staging with a controlled scheduler and synthetic data\.
  - **Unknown:** Static wiring does not establish runtime dispatch\.

### SERVICE DECLARATION

- **Service declaration: Fixture\\SyntheticIntegration\\CommandDecorator** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; decorates=Fixture\\SyntheticIntegration\\CommandFixture; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\CommandDecorator\. [F010]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\CommandFixture** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\CommandFixture\. [F029] [F021]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Controller** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Controller\. [F030]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Data\\RecordDefinition** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Data\\RecordDefinition\. [F031] [F032]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Data\\RecordExtension** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Data\\RecordExtension\. [F033] [F034]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Scheduled\\RebuildTask** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Scheduled\\RebuildTask\. [F035] [F027]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Scheduled\\RebuildTaskHandler** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Scheduled\\RebuildTaskHandler\. [F036] [F028]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Subscriber\\ConfigurationReader** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Subscriber\\ConfigurationReader\. [F037]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

- **Service declaration: Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber** — A service, alias, or decoration declaration is present in source\. Statically reported details: path=src/Resources/config/services\.xml; kind=SERVICE; source\_format=XML; abstract=false; class=Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber\. [F026] [F038]
  - **What to verify:** Does the effective container resolve the declared service relationship as intended?
  - **Safe setup:** Use a staging or disposable environment and synthetic data where applicable\.
  - **Suggested check:** In staging, inspect effective container registration and alias/decorator resolution\.
  - **Unknown:** The report preserves declarations and does not resolve effective container configuration\.

### UNRESOLVED DECLARATION

- **Investigate unresolved DYNAMIC\_DAL\_ENTITY\_NAME** — The report could not establish the meaning of this declaration: DAL entity relationship is not a literal return value\.\.
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location manually in a development or staging checkout\.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution\.
  - **Suggested check:** Add a focused manual check only after its meaning is understood\.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted\.
  - **Unresolved source:** `src/Data/RecordExtension.php`:9 (DYNAMIC\_DAL\_ENTITY\_NAME)


## Evidence references

- [F001] Fact `fact-0a95eca4f0d0566960c2a67107115f290a99bc5205a582fc5885ea62d40a2f86`; evidence `ev-f7d29a2af0328c2e079c4cc99d94b8242f5e7aeb9e4ed614515c187290c59bd4` — `composer.json`:2.
- [F002] Fact `fact-226e2ac337725a889a47c1eadb84c647e2f33e9e97de539d3ca5e64b6f6f9a2f`; evidence `ev-cb35df2dddf8282dd95f071f2303771021854b396ed84ad704ecbf604cc89978` — `composer.json`:5.
- [F003] Fact `fact-8c0d6ccf3ae23776a054cb9c8f3939a5ac7f36004eede0470ce3799af8092db3`; evidence `ev-84f0be6197141b7b3ddb583d30a5ebd902a2f155e325ad7e2fafd6e8198f479b` — `composer.json`:3.
- [F004] Fact `fact-d18b6531d6b2032095fb1009801816dcfd27d378ae4934c9fcdf9d9a381fcadb`; evidence `ev-fa06ecf5391d12cd66c6f07468240d7f4ef23b8d92afef98bf489c3a9800fa99` — `composer.json`:8.
- [F005] Fact `fact-39141e2b07d8238a665335221a6945a5987f409f21af9438a1d1bd4d738d5620`; evidence `ev-1ef4291710a5e4d5846b748571fe60b85d08158950d09defbedc54bc72f6c769` — `composer.json`:8.
- [F006] Fact `fact-7933bced128e9437a1c7426e9b10b78a68486a28783efafa4a8f7eda43191731`; evidence `ev-ff2cb17a69d0f8316aeab232a09d34544ff73226d385b7ddf3cd31dff61af846` — `composer.json`:5.
- [F007] Fact `fact-b6c96a20e6827ebce16ff359ac5e6a29f87ec7e2ac4adbae43df53464c2bc95d`; evidence `ev-86b5cb4af3e96f836c2fcf5e5e85a393ff7137f3a98b6a2130868cbda19b7cb8` — `composer.json`:3.
- [F008] Fact `fact-dfa8adf3c28ae1957203a298fe32e8319255072552864137d3f9680818d13f1e`; evidence `ev-0e497225d9d7a342364108eb5886170868f0166225fd93aa3b2482c1214299bc` — `src/SyntheticIntegration.php`:10–16.
- [F009] Fact `fact-c7f64b4e0fb878c76135861d0a791627d400e2be434eb2557270d883a03827a1`; evidence `ev-20caadd95b58db1728cdfccb77f0f04108753709ccb929c83b01213061e16c41` — `src/Migration/Migration1700000000.php`:10–29.
- [F010] Fact `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005`; evidence `ev-5fa20a129cb630600328314d7de848a111bee78ececfa66952e16c58bcc0d1c6` — `src/Resources/config/services.xml`:24.
- [F011] Fact `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef`; evidence `ev-479e5b68b2c8c871a9dcef01a8600739394b0cc7edcd69e64ee5a2820b7beebe` — `src/Controller/Controller.php`:12.
- [F012] Fact `fact-5475d40939ff902460b1542a761e777666311b65b705505cf28cc90de9e42681`; evidence `ev-bdd91ac6274e296c319fdd460b51b2fb392e74c1d4b5b8e2f8ae76d4476f586e` — `src/Data/RecordDefinition.php`:11–22.
- [F013] Fact `fact-f8ca58573d259c247bdcea50021d3fd7206914d05f5af82b7cfde5fc0b0ff1ba`; evidence `ev-b9820c81840c84011474730bc09fef4f8ebb36ef278484f73c19d2b6167f582a` — `src/Data/RecordDefinition.php`:20.
- [F014] Fact `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad`; evidence `ev-5bccd373f54d6f9a47b1769d8b990a5f042347391f5b977fc403f6bd88177a1c` — `src/Data/RecordExtension.php`:9–15.
- [F015] Fact `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938`; evidence `ev-ea54aff47aa2a53f7edc73bc1e1e922d7a5b2c4a18ff1eab7665c0dce7af3428` — `src/Subscriber/FixtureSubscriber.php`:9–19.
- [F016] Fact `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a`; evidence `ev-c35386e66bdb7a940a8666fd37dc985f9f5ea170d938950c78bdb70e887c11e3` — `src/Subscriber/FixtureSubscriber.php`:13.
- [F017] Fact `fact-6e0a78b91ed3ec19e15a2b1728b0a3bcc6fdbc7139df0f1f9f481d66d627c422`; evidence `ev-bb4bd3ba443f541177eb13de041dae1332d97f20e600cc226cfd03d2a7d3a11a` — `src/Scheduled/RebuildTask.php`:9–20.
- [F018] Fact `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`; evidence `ev-c927910d2901eb8d8b23a35b145b33c5637493e9c3527c167b5fd5b71b6348de` — `src/Scheduled/RebuildTaskHandler.php`:10–16.
- [F019] Fact `fact-3c8393738aca4bfda2f794aa960094d143fba15040b62bd96b4bd4b60898057d`; evidence `ev-217c1b68b4cf91e08399f09c8a23541bd5cf13bd088f246ae916de3412e3d8a5` — `src/SyntheticIntegration.php`:12–15.
- [F020] Fact `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651`; evidence `ev-97c321c4094e9e8a9083425d8410d48393d0ed8e8e45603e3b42fc877a780fd3` — `src/Resources/config/routes.xml`:1–8.
- [F021] Fact `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`; evidence `ev-abff9da6d0b37e438cb3800e7651b956d2a6db4518f98bce32232ca8c5dbec82` — `src/Resources/config/services.xml`:6.
- [F022] Fact `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59`; evidence `ev-8d317eb1cd1ba1d812dce0f3d2f80198460e8bad7602d1c2aefedc984aecc62d` — `src/Command.php`:12–19.
- [F023] Fact `fact-d630f02d3cc91c515c29dc0054879837455a055f65753eb6ba656316db1703ee`; evidence `ev-200861b56c7f51781a4472bab06aa445896b5aa790344fc4de7d96aa71252918` — `src/Subscriber/ConfigurationReader.php`:17.
- [F024] Fact `fact-a49add590857d04080f9db703cb90ec19ed1a383b1b4a2ffea3e0d23c79625de`; evidence `ev-8176a8c489af5f493634610ae5fa0c618802175ee4c5b72ede56aef35ad72e77` — `src/Controller/Controller.php`:9.
- [F025] Fact `fact-25aaf21d93e6ac2f261b1a309b921ef88c2bafff55f840e7d8140d6d5eff741f`; evidence `ev-b89763425e55585af6e0727ed441b216e9aa2239d90a06f7d3f0c14ac1f50e84` — `src/Resources/config/routes.xml`:1–8.
- [F026] Fact `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916`; evidence `ev-3e78d1540a75a83612213728f94d4bf13f72a405e7d50a5dabe21f78f4315448` — `src/Resources/config/services.xml`:21.
- [F027] Fact `fact-e844c8377a58e506c54aaece9934f1f6569007cb87286ca7cbfabac2b9d81352`; evidence `ev-7240174f21d161f9ee8d1af9d4cb3191603dd5e4f037d4ed755ef77d06059255` — `src/Resources/config/services.xml`:9.
- [F028] Fact `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39`; evidence `ev-b0ebec8199e3b3f5c92d3f61116b7a74c99db04b1d45b4d54672c1e5fa94aa86` — `src/Resources/config/services.xml`:12.
- [F029] Fact `fact-b06e74dea0ed4f6f2ad99097447a79fd9e99a54edf9bef9f099800a3c3012799`; evidence `ev-460c8511491f64e3a3fad3f22c5a034322685bdaf8fb27882773a8a7ec6f3fef` — `src/Resources/config/services.xml`:5–6.
- [F030] Fact `fact-9d98c62559f80afafc7b29198d74aed7a936cacfc81a35d132a1a31cfc4360e2`; evidence `ev-ae6239a91e42d29007250852eafea9bad7802c50b4a4e9e74d30190d2d0a069e` — `src/Resources/config/services.xml`:4.
- [F031] Fact `fact-6377af18cbebf55cfe1da70e1d022b28cb6b221c5c5e0fae29f38db4b71dd052`; evidence `ev-04a8c30e47c9e1ce3bec2d49bcb3e2847b0ea0c7cb106fdd4dac0bac9aef8bc1` — `src/Resources/config/services.xml`:15.
- [F032] Fact `fact-8d7b2c6b12c50b250b9ff7a7f432a233e63e7963acacaf9e2b1ba5dd8ec283a5`; evidence `ev-3dbfac2a20149a43ee8465aa56a1b038e672ecd2eba3d9b46868f21d57ce9abd` — `src/Resources/config/services.xml`:14–15.
- [F033] Fact `fact-47e3017fcc2ada07ab0ebcd8e1792fc444fc2cd01433f5433891a603776cbbac`; evidence `ev-72d0699fb1fec577b04638d22e7e434cb0bb7cf1d1739597f3fad3433d055cbe` — `src/Resources/config/services.xml`:17–18.
- [F034] Fact `fact-eb8a33e1f317cd5bd0fe5721fcc3837e5d3e798e96f0fbd26f568af5650c33fb`; evidence `ev-a6bef2aaaf682a064d5e5a95005173b0d319c3b6671a88dcc28a40cd021190f6` — `src/Resources/config/services.xml`:18.
- [F035] Fact `fact-5be3fcba21b4540f4c4f91133bb435b871334065ae3110448fa59b017a75b26c`; evidence `ev-af28067b9a431a39f280c7ed05e4672192b7b46f71490397b3a7b65b273a6ea8` — `src/Resources/config/services.xml`:8–9.
- [F036] Fact `fact-2bce75e963beb7a4e33facbdb460f9cc72988dfddb99957ce7491c160fddd6d1`; evidence `ev-bc6d3ea9f62f0f3bcae2659a50bb3214c5b2d9475f9283b40b9be7d2bdb39207` — `src/Resources/config/services.xml`:11–12.
- [F037] Fact `fact-bde22ad0adf40b544ddbbfa1cfac5f7e1f2f2ac6d11de419db013f114923e51c`; evidence `ev-1f6cf39d54a5679acead8db19dbf37eb5fc974a3e44751eff22869696b066edd` — `src/Resources/config/services.xml`:23.
- [F038] Fact `fact-89f4e9034e6d6d8888ac3e12a496296e4386f7c97a671efb6a7122ab5310d5db`; evidence `ev-b81be6bb4e36de3eb13e750f201b74ab5f64a9c9431d1344b5c9b53dfaba918b` — `src/Resources/config/services.xml`:20–21.
- [F039] Fact `fact-cf527aa74455b17871591f76a087e51848f6801395914b8e50e26e5f1f0765e4`; evidence `ev-624e16b467cc8dacbee459335e013279385bae94b82cfb2af5e9d64332bb6d98` — `src/Subscriber/FixtureSubscriber.php`:16–18.
- [F040] Fact `fact-d120d4e3451e384136028b575fee003ab270332d6cb784fde8c05826a2c630be`; evidence `ev-bc1105d44738fae3c59f38afebaf5815fcf6c45dbcf2fc5f183e3f833577df61` — `src/Command.php`:15–18.

## Analysis limitations

- Extension code is not executed and runtime behavior is not verified.
- Effective container configuration and database state are not resolved or checked.
- Declared compatibility does not guarantee compatibility.
- Dynamic and unsupported declarations remain unresolved.
- The report does not reconstruct complete business logic.
- Markdown rendering is not a general-purpose secret scanner.

