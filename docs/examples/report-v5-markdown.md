# ExtensionLens report

## Extension overview

- **Package:** fixture/synthetic-integration
- **Target:** fixtures/shopware/SyntheticIntegration
- **Plugin class:** Fixture\\SyntheticIntegration\\SyntheticIntegration
- **Platform detection:** CONFIRMED
- **Detection indicators:** COMPOSER\_PLUGIN\_TYPE, COMPOSER\_PLUGIN\_CLASS, SHOPWARE\_CORE\_DEPENDENCY, SHOPWARE\_PLUGIN\_INHERITANCE
- Declared compatibility is not a verified compatibility guarantee.

## Analysis summary

- **Status:** PARTIAL
- **Stage:** SEMANTIC\_ANALYSIS
- **Indexed files:** 13
- **Parsed PHP files:** 10
- **Coverage:** visited\\\_entries=21, indexed\\\_files=13, indexed\\\_bytes=6609, php\\\_files=10, parsed\\\_php\\\_files=10, parse\\\_error\\\_php\\\_files=0, excluded\\\_entries=0, limit\\\_issues=0, facts=110, unresolved\\\_references=1, platform\\\_facts=38, platform\\\_unresolved=1, configuration\\\_files=1, platform\\\_limit\\\_issues=0
- **Unresolved declarations:** 1
- **Analysis message:** Semantic observations were derived from the supported static subset with declared limitations.

## Functional capabilities

These are deterministic semantic observations derived from direct facts; they are not direct source facts.

- **DATABASE\_MIGRATION: Database migration** — Migration Fixture\\SyntheticIntegration\\Migration\\Migration1700000000 declares update\(\) and updateDestructive\(\). [fact: `fact-c7f64b4e0fb878c76135861d0a791627d400e2be434eb2557270d883a03827a1`]
- **SERVICE\_DECORATION: Service decoration** — Service Fixture\\SyntheticIntegration\\CommandDecorator decorates service Fixture\\SyntheticIntegration\\CommandFixture. [fact: `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005`]
- **HTTP\_ENTRY\_POINT: HTTP entry point** — Route on Fixture\\SyntheticIntegration\\Controller::show declares name fixture.synthetic.item and path /item with HTTP methods GET. [fact: `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef`]
- **DAL\_INTEGRATION: Data abstraction layer integration** — Entity definition Fixture\\SyntheticIntegration\\Data\\RecordDefinition declares entity fixture\_synthetic\_record. [fact: `fact-5475d40939ff902460b1542a761e777666311b65b705505cf28cc90de9e42681`] [fact: `fact-f8ca58573d259c247bdcea50021d3fd7206914d05f5af82b7cfde5fc0b0ff1ba`]
- **DAL\_INTEGRATION: Data abstraction layer integration** — Entity extension Fixture\\SyntheticIntegration\\Data\\RecordExtension declares a relationship to definition Fixture\\SyntheticIntegration\\Data\\RecordDefinition. [fact: `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad`]
- **EVENT\_DRIVEN\_INTEGRATION: Event-driven integration** — Declares event fixture.synthetic.event handled by Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber::onFixtureEvent. [fact: `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938`] [fact: `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a`]
- **SCHEDULED\_PROCESSING: Scheduled processing** — Declares scheduled task fixture.synthetic.rebuild; default interval 600 seconds. [fact: `fact-6e0a78b91ed3ec19e15a2b1728b0a3bcc6fdbc7139df0f1f9f481d66d627c422`] [fact: `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`] Limitations: A declaration does not establish that the task is scheduled or dispatched at runtime..
- **PLUGIN\_LIFECYCLE: Plugin lifecycle hook** — Shopware plugin class Fixture\\SyntheticIntegration\\SyntheticIntegration declares lifecycle method install\(\). Directly visible calls: activate. [fact: `fact-3c8393738aca4bfda2f794aa960094d143fba15040b62bd96b4bd4b60898057d`]
- **HTTP\_ENTRY\_POINT: HTTP entry point** — Route on Fixture\\SyntheticIntegration\\Controller::show declares name fixture.synthetic.xml and path /fixture/synthetic with HTTP methods GET. [fact: `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651`]
- **CLI\_COMMAND: CLI command** — Declares CLI command fixture:inspect on Fixture\\SyntheticIntegration\\CommandFixture; declared execution method Fixture\\SyntheticIntegration\\CommandFixture::execute; description: Inspect the synthetic fixture. [fact: `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`] [fact: `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59`]
- **CONFIGURATION\_ACCESS: Configuration access** — SystemConfigService::get\(\) accesses the literal key FixtureSyntheticIntegration.config.enabled. [fact: `fact-d630f02d3cc91c515c29dc0054879837455a055f65753eb6ba656316db1703ee`]

## Integration points

### HTTP routes and imports

- Route `fixture.synthetic.item` at `/item` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`. Scope: store-api. [fact: `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef`]
- Route `fixture.synthetic.xml` at `/fixture/synthetic` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`. Scope: store-api. [fact: `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651`]
- Class-level route defaults include path `/fixture` and scope store-api; these defaults are not standalone endpoints. [fact: `fact-a49add590857d04080f9db703cb90ec19ed1a383b1b4a2ffea3e0d23c79625de`]
- Route import declares resource `../Controller/*.php` (attribute). [fact: `fact-25aaf21d93e6ac2f261b1a309b921ef88c2bafff55f840e7d8140d6d5eff741f`]

### Event subscribers

- Subscriber `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` declares `fixture.synthetic.event` → `onFixtureEvent`. Registration evidence is static and does not establish runtime registration. [fact: `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938`] [fact: `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a`] [fact: `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916`]

### Console commands

- Command `fixture:inspect` declares method `Fixture\SyntheticIntegration\CommandFixture::execute`: Inspect the synthetic fixture. [fact: `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59`] [fact: `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`]

### Scheduled tasks and handlers

- Task `fixture.synthetic.rebuild` declares an interval of 600 seconds; declared handlers: Fixture\\SyntheticIntegration\\Scheduled\\RebuildTaskHandler. [fact: `fact-6e0a78b91ed3ec19e15a2b1728b0a3bcc6fdbc7139df0f1f9f481d66d627c422`] [fact: `fact-e844c8377a58e506c54aaece9934f1f6569007cb87286ca7cbfabac2b9d81352`] [fact: `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`]
- Handler relationship: `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`::`run`. [fact: `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`] [fact: `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39`]

### Services, aliases, factories and decoration

- SERVICE `Fixture\SyntheticIntegration\CommandDecorator` class `Fixture\SyntheticIntegration\CommandDecorator` decorates `Fixture\SyntheticIntegration\CommandFixture`. [fact: `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005`]
- SERVICE `Fixture\SyntheticIntegration\CommandFixture` class `Fixture\SyntheticIntegration\CommandFixture`; tags: console.command. [fact: `fact-b06e74dea0ed4f6f2ad99097447a79fd9e99a54edf9bef9f099800a3c3012799`] [fact: `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`]
- SERVICE `Fixture\SyntheticIntegration\Controller` class `Fixture\SyntheticIntegration\Controller`. [fact: `fact-9d98c62559f80afafc7b29198d74aed7a936cacfc81a35d132a1a31cfc4360e2`]
- SERVICE `Fixture\SyntheticIntegration\Data\RecordDefinition` class `Fixture\SyntheticIntegration\Data\RecordDefinition`; tags: shopware.entity.definition. [fact: `fact-8d7b2c6b12c50b250b9ff7a7f432a233e63e7963acacaf9e2b1ba5dd8ec283a5`] [fact: `fact-6377af18cbebf55cfe1da70e1d022b28cb6b221c5c5e0fae29f38db4b71dd052`]
- SERVICE `Fixture\SyntheticIntegration\Data\RecordExtension` class `Fixture\SyntheticIntegration\Data\RecordExtension`; tags: shopware.entity.extension. [fact: `fact-47e3017fcc2ada07ab0ebcd8e1792fc444fc2cd01433f5433891a603776cbbac`] [fact: `fact-eb8a33e1f317cd5bd0fe5721fcc3837e5d3e798e96f0fbd26f568af5650c33fb`]
- SERVICE `Fixture\SyntheticIntegration\Scheduled\RebuildTask` class `Fixture\SyntheticIntegration\Scheduled\RebuildTask`; tags: shopware.scheduled.task. [fact: `fact-5be3fcba21b4540f4c4f91133bb435b871334065ae3110448fa59b017a75b26c`] [fact: `fact-e844c8377a58e506c54aaece9934f1f6569007cb87286ca7cbfabac2b9d81352`]
- SERVICE `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler` class `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`; tags: messenger.message\_handler. [fact: `fact-2bce75e963beb7a4e33facbdb460f9cc72988dfddb99957ce7491c160fddd6d1`] [fact: `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39`]
- SERVICE `Fixture\SyntheticIntegration\Subscriber\ConfigurationReader` class `Fixture\SyntheticIntegration\Subscriber\ConfigurationReader`. [fact: `fact-bde22ad0adf40b544ddbbfa1cfac5f7e1f2f2ac6d11de419db013f114923e51c`]
- SERVICE `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` class `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber`; tags: kernel.event\_subscriber. [fact: `fact-89f4e9034e6d6d8888ac3e12a496296e4386f7c97a671efb6a7122ab5310d5db`] [fact: `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916`] [fact: `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916`]

### Configuration declarations and access

- System configuration `FixtureSyntheticIntegration.config.enabled` accessed with `get`. [fact: `fact-d630f02d3cc91c515c29dc0054879837455a055f65753eb6ba656316db1703ee`]
- Configuration file `src/Resources/config/services.xml` (XML) has inventory status SUPPORTED\_STATIC\_SUBSET.

### Migrations

- Migration `Fixture\SyntheticIntegration\Migration\Migration1700000000` has timestamp 1700000000. Declares update=yes, updateDestructive=yes. No database operation category was statically classified. [fact: `fact-c7f64b4e0fb878c76135861d0a791627d400e2be434eb2557270d883a03827a1`]

### Data Abstraction Layer

- ENTITY\_DEFINITION `Fixture\SyntheticIntegration\Data\RecordDefinition` declares entity `fixture_synthetic_record`; field `label` (StringField). [fact: `fact-5475d40939ff902460b1542a761e777666311b65b705505cf28cc90de9e42681`] [fact: `fact-6377af18cbebf55cfe1da70e1d022b28cb6b221c5c5e0fae29f38db4b71dd052`] [fact: `fact-f8ca58573d259c247bdcea50021d3fd7206914d05f5af82b7cfde5fc0b0ff1ba`]
- ENTITY\_EXTENSION `Fixture\SyntheticIntegration\Data\RecordExtension` related to `Fixture\SyntheticIntegration\Data\RecordDefinition`. [fact: `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad`] [fact: `fact-eb8a33e1f317cd5bd0fe5721fcc3837e5d3e798e96f0fbd26f568af5650c33fb`]

### Plugin lifecycle

- Plugin lifecycle method `Fixture\SyntheticIntegration\SyntheticIntegration::install` contains visible calls: activate. [fact: `fact-3c8393738aca4bfda2f794aa960094d143fba15040b62bd96b4bd4b60898057d`]


## Component relationships

- DAL\_EXTENSION\_DEFINITION: `Fixture\SyntheticIntegration\Data\RecordExtension` → `Fixture\SyntheticIntegration\Data\RecordDefinition` — Entity extension declares its related definition. [fact: `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad`] Limitations: This records a static declaration and does not establish runtime execution..
- COMMAND\_METHOD: `Fixture\SyntheticIntegration\CommandFixture` → `Fixture\SyntheticIntegration\CommandFixture::execute` — Command fixture:inspect declares this execution method. [fact: `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`] [fact: `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59`] Limitations: This records a static declaration and does not establish runtime execution..
- SERVICE\_DECORATION: `Fixture\SyntheticIntegration\CommandDecorator` → `Fixture\SyntheticIntegration\CommandFixture` — Service declaration names the decorated service. [fact: `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005`] Limitations: This records a static declaration and does not establish runtime execution..
- CONTROLLER\_ROUTE: `Fixture\SyntheticIntegration\Controller::show` → `fixture.synthetic.item` — Controller method declares this route. [fact: `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef`] Limitations: This records a static declaration and does not establish runtime execution..
- SUBSCRIBER\_HANDLER: `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` → `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber::onFixtureEvent` — Declares event fixture.synthetic.event on this handler method. [fact: `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938`] [fact: `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a`] Limitations: This records a static declaration and does not establish runtime execution..
- SCHEDULED\_TASK\_HANDLER: `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler::run` — A static task-to-handler declaration identifies this handler method. [fact: `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39`] [fact: `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`] Limitations: This records a static declaration and does not establish runtime execution..
- CONTROLLER\_ROUTE: `Fixture\SyntheticIntegration\Controller::show` → `fixture.synthetic.xml` — Controller method declares this route. [fact: `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651`] Limitations: This records a static declaration and does not establish runtime execution..

## Unresolved declarations

- **DYNAMIC\_DAL\_ENTITY\_NAME** — DAL entity relationship is not a literal return value. (`src/Data/RecordExtension.php`:9; DYNAMIC)

## Evidence references

- Fact `fact-01a69febccd3feb4dd0ae35f45768fdff40e29567ef438e8571d1fba4ef5c938`; evidence `ev-ea54aff47aa2a53f7edc73bc1e1e922d7a5b2c4a18ff1eab7665c0dce7af3428` — `src/Subscriber/FixtureSubscriber.php`:9–19.
- Fact `fact-0c50763266ffc0ba8ffe2c9aac6fd3b819425d260bca90cd0150401f2cb59651`; evidence `ev-97c321c4094e9e8a9083425d8410d48393d0ed8e8e45603e3b42fc877a780fd3` — `src/Resources/config/routes.xml`:1–8.
- Fact `fact-1a99ecb35756d9f03f89642fb797be5c5a1cf7dbce91d9bd420daa0ebf3b640a`; evidence `ev-c35386e66bdb7a940a8666fd37dc985f9f5ea170d938950c78bdb70e887c11e3` — `src/Subscriber/FixtureSubscriber.php`:13.
- Fact `fact-25aaf21d93e6ac2f261b1a309b921ef88c2bafff55f840e7d8140d6d5eff741f`; evidence `ev-b89763425e55585af6e0727ed441b216e9aa2239d90a06f7d3f0c14ac1f50e84` — `src/Resources/config/routes.xml`:1–8.
- Fact `fact-2bce75e963beb7a4e33facbdb460f9cc72988dfddb99957ce7491c160fddd6d1`; evidence `ev-bc6d3ea9f62f0f3bcae2659a50bb3214c5b2d9475f9283b40b9be7d2bdb39207` — `src/Resources/config/services.xml`:11–12.
- Fact `fact-31d26bcd232662ddba79d3613622924a42bc0e2b49a97332cc8162c92a709fef`; evidence `ev-479e5b68b2c8c871a9dcef01a8600739394b0cc7edcd69e64ee5a2820b7beebe` — `src/Controller/Controller.php`:12.
- Fact `fact-3c8393738aca4bfda2f794aa960094d143fba15040b62bd96b4bd4b60898057d`; evidence `ev-217c1b68b4cf91e08399f09c8a23541bd5cf13bd088f246ae916de3412e3d8a5` — `src/SyntheticIntegration.php`:12–15.
- Fact `fact-47e3017fcc2ada07ab0ebcd8e1792fc444fc2cd01433f5433891a603776cbbac`; evidence `ev-72d0699fb1fec577b04638d22e7e434cb0bb7cf1d1739597f3fad3433d055cbe` — `src/Resources/config/services.xml`:17–18.
- Fact `fact-5475d40939ff902460b1542a761e777666311b65b705505cf28cc90de9e42681`; evidence `ev-bdd91ac6274e296c319fdd460b51b2fb392e74c1d4b5b8e2f8ae76d4476f586e` — `src/Data/RecordDefinition.php`:11–22.
- Fact `fact-5be3fcba21b4540f4c4f91133bb435b871334065ae3110448fa59b017a75b26c`; evidence `ev-af28067b9a431a39f280c7ed05e4672192b7b46f71490397b3a7b65b273a6ea8` — `src/Resources/config/services.xml`:8–9.
- Fact `fact-6377af18cbebf55cfe1da70e1d022b28cb6b221c5c5e0fae29f38db4b71dd052`; evidence `ev-04a8c30e47c9e1ce3bec2d49bcb3e2847b0ea0c7cb106fdd4dac0bac9aef8bc1` — `src/Resources/config/services.xml`:15.
- Fact `fact-66d84a02a3c6fce42cc81bb72c73762593b7d6c9fe566053d437a897d0a040ad`; evidence `ev-5bccd373f54d6f9a47b1769d8b990a5f042347391f5b977fc403f6bd88177a1c` — `src/Data/RecordExtension.php`:9–15.
- Fact `fact-6cd595dd758b33035d5cd9cab7c9f745080a01b31941d2c52d3ce5405f791916`; evidence `ev-3e78d1540a75a83612213728f94d4bf13f72a405e7d50a5dabe21f78f4315448` — `src/Resources/config/services.xml`:21.
- Fact `fact-6e0a78b91ed3ec19e15a2b1728b0a3bcc6fdbc7139df0f1f9f481d66d627c422`; evidence `ev-bb4bd3ba443f541177eb13de041dae1332d97f20e600cc226cfd03d2a7d3a11a` — `src/Scheduled/RebuildTask.php`:9–20.
- Fact `fact-70604bd624b7564bb4fe348c1658fd1fd4a88ec76058fda81e18d2e5e7947f39`; evidence `ev-b0ebec8199e3b3f5c92d3f61116b7a74c99db04b1d45b4d54672c1e5fa94aa86` — `src/Resources/config/services.xml`:12.
- Fact `fact-802d23bc2cdd580b0442fe2825dccc716e98453a2fb26ed86ed529f5ad19a7bf`; evidence `ev-c927910d2901eb8d8b23a35b145b33c5637493e9c3527c167b5fd5b71b6348de` — `src/Scheduled/RebuildTaskHandler.php`:10–16.
- Fact `fact-89f4e9034e6d6d8888ac3e12a496296e4386f7c97a671efb6a7122ab5310d5db`; evidence `ev-b81be6bb4e36de3eb13e750f201b74ab5f64a9c9431d1344b5c9b53dfaba918b` — `src/Resources/config/services.xml`:20–21.
- Fact `fact-8d7b2c6b12c50b250b9ff7a7f432a233e63e7963acacaf9e2b1ba5dd8ec283a5`; evidence `ev-3dbfac2a20149a43ee8465aa56a1b038e672ecd2eba3d9b46868f21d57ce9abd` — `src/Resources/config/services.xml`:14–15.
- Fact `fact-9d98c62559f80afafc7b29198d74aed7a936cacfc81a35d132a1a31cfc4360e2`; evidence `ev-ae6239a91e42d29007250852eafea9bad7802c50b4a4e9e74d30190d2d0a069e` — `src/Resources/config/services.xml`:4.
- Fact `fact-a49add590857d04080f9db703cb90ec19ed1a383b1b4a2ffea3e0d23c79625de`; evidence `ev-8176a8c489af5f493634610ae5fa0c618802175ee4c5b72ede56aef35ad72e77` — `src/Controller/Controller.php`:9.
- Fact `fact-b06e74dea0ed4f6f2ad99097447a79fd9e99a54edf9bef9f099800a3c3012799`; evidence `ev-460c8511491f64e3a3fad3f22c5a034322685bdaf8fb27882773a8a7ec6f3fef` — `src/Resources/config/services.xml`:5–6.
- Fact `fact-bde22ad0adf40b544ddbbfa1cfac5f7e1f2f2ac6d11de419db013f114923e51c`; evidence `ev-1f6cf39d54a5679acead8db19dbf37eb5fc974a3e44751eff22869696b066edd` — `src/Resources/config/services.xml`:23.
- Fact `fact-bf9673fc17ca8219b6e91289b62f753e90729c7ce3135db6e1062e2f4983c005`; evidence `ev-5fa20a129cb630600328314d7de848a111bee78ececfa66952e16c58bcc0d1c6` — `src/Resources/config/services.xml`:24.
- Fact `fact-c65718144f3832249b0a12eb835d030921c770a948e9ff8885e1649b87bb8243`; evidence `ev-abff9da6d0b37e438cb3800e7651b956d2a6db4518f98bce32232ca8c5dbec82` — `src/Resources/config/services.xml`:6.
- Fact `fact-c7f64b4e0fb878c76135861d0a791627d400e2be434eb2557270d883a03827a1`; evidence `ev-20caadd95b58db1728cdfccb77f0f04108753709ccb929c83b01213061e16c41` — `src/Migration/Migration1700000000.php`:10–29.
- Fact `fact-d630f02d3cc91c515c29dc0054879837455a055f65753eb6ba656316db1703ee`; evidence `ev-200861b56c7f51781a4472bab06aa445896b5aa790344fc4de7d96aa71252918` — `src/Subscriber/ConfigurationReader.php`:17.
- Fact `fact-d8bb80e79e162778fab8dc0225cc802e8c009f7e7ca9a228d912766925753f59`; evidence `ev-8d317eb1cd1ba1d812dce0f3d2f80198460e8bad7602d1c2aefedc984aecc62d` — `src/Command.php`:12–19.
- Fact `fact-e844c8377a58e506c54aaece9934f1f6569007cb87286ca7cbfabac2b9d81352`; evidence `ev-7240174f21d161f9ee8d1af9d4cb3191603dd5e4f037d4ed755ef77d06059255` — `src/Resources/config/services.xml`:9.
- Fact `fact-eb8a33e1f317cd5bd0fe5721fcc3837e5d3e798e96f0fbd26f568af5650c33fb`; evidence `ev-a6bef2aaaf682a064d5e5a95005173b0d319c3b6671a88dcc28a40cd021190f6` — `src/Resources/config/services.xml`:18.
- Fact `fact-f8ca58573d259c247bdcea50021d3fd7206914d05f5af82b7cfde5fc0b0ff1ba`; evidence `ev-b9820c81840c84011474730bc09fef4f8ebb36ef278484f73c19d2b6167f582a` — `src/Data/RecordDefinition.php`:20.

## Analysis limitations

- Extension code is not executed and runtime behavior is not verified.
- Effective container configuration and database state are not resolved or checked.
- Declared compatibility does not guarantee compatibility.
- Dynamic and unsupported declarations remain unresolved.
- The report does not reconstruct complete business logic.
- Markdown rendering is not a general-purpose secret scanner.

