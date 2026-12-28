# ExtensionLens functional summary

> Static declarations and deterministic interpretations are separated from proposed manual QA checks. Nothing here confirms runtime behavior.

## Extension overview

- **Package:** `frosh/frosh-platform-template-mail`
- **Version:** `4.0.0`
- **Plugin class:** `Frosh\TemplateMail\FroshPlatformTemplateMail`
- **Platform detection:** CONFIRMED
- **Declared dependencies:** `shopware/core: ~6.5.8 || ~6.6.0 || ~6.7.0`
- **Declared compatibility:** `shopware/core: ~6.5.8 || ~6.6.0 || ~6.7.0`
- Metadata sources: [F001] [F002] [F003] [F004] [F005] [F006] [F007]
- Declared constraints are not verified compatibility guarantees.

## Analysis coverage

- **Upstream analysis status:** PARTIAL
- **Overall QA report status:** PARTIAL
- **QA generation status:** PARTIAL
- **Stage:** SEMANTIC_ANALYSIS
- **Indexed files:** 31
- **Parsed PHP files:** 20
- **Coverage limits:** Indexed files=31, Parsed php files=20, Limit issues=0, Platform limit issues=0

## Areas with declared integrations

- Supported declarations were reported for: Event-driven integrations (2); Console commands (1); Configuration (1); Data abstraction layer (6).
- A subscriber declaration maps `Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent` to `onFlowSendMailActionEvent` [F008] [F009].

## Functional summary

Deterministic interpretations group direct source facts; they do not establish business outcomes or execution.

- **CLI command:** 1 observation — Declares CLI command frosh:template-mail:export on `Frosh\TemplateMail\Command\ExportCommand`; declared execution method `Frosh\TemplateMail\Command\ExportCommand::execute`; description: Export mail templates from database to file system. [F010]
- **Data abstraction layer integration:** 6 observations — Entity extension `Frosh\TemplateMail\Extension\Content\MailTemplate\MailTemplateExtension` declares a relationship to definition `Shopware\Core\Content\MailTemplate\MailTemplateDefinition`. EntityRepository operation search is statically declared in `Frosh\TemplateMail\Subscriber\FlowSubscriber::getTechnicalName()`. [F011] [F012] [F013]
- **Event-driven integration:** 1 observation — Declares event `Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent` handled by `Frosh\TemplateMail\Subscriber\FlowSubscriber::onFlowSendMailActionEvent`. [F008] [F009]
- Semantic status: PARTIAL; Status=PARTIAL.

### Evidence-backed component relationships
- **Established declaration links:**
  - Command method: `Frosh\TemplateMail\Command\ExportCommand` → `Frosh\TemplateMail\Command\ExportCommand::execute`; Command frosh:template-mail:export declares this execution method. [F010]
  - Subscriber handler: `Frosh\TemplateMail\Subscriber\FlowSubscriber` → `Frosh\TemplateMail\Subscriber\FlowSubscriber::onFlowSendMailActionEvent`; Declares event `Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent` on this handler method. [F008] [F009]
  - Data abstraction layer extension to definition: `Frosh\TemplateMail\Extension\Content\MailTemplate\MailTemplateExtension` → `Shopware\Core\Content\MailTemplate\MailTemplateDefinition`; Entity extension declares its related definition. [F012]

## Integration points

### HTTP routes and imports
- No supported route declarations or imports were reported.

### Event declarations
- **Subscribers and event mappings:**
  - `Frosh\TemplateMail\Subscriber\FlowSubscriber` declares `Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent` → `onFlowSendMailActionEvent` [F008]; registration declarations do not establish runtime registration. [F008] [F009]
  - `Frosh\TemplateMail\Subscriber\MailTemplateSubscriber` has no event mapping that could be statically resolved; registration declarations do not establish runtime registration. [F014]
### Services and decoration
- No supported service declarations were reported.

### Commands and scheduled processing
- **Commands:**
  - `frosh:template-mail:export` → `Frosh\TemplateMail\Command\ExportCommand::execute`: Export mail templates from database to file system [F010]

## Configuration

- **Declared fields:**
  - Field `debugMode` (bool); labels: default: Enable debug mode; de-DE: Debug-Modus aktivieren; default present=no; default contents are omitted. [F015]

## Data model

- **DAL declarations and operations:**
  - Entity extension `Frosh\TemplateMail\Extension\Content\MailTemplate\MailTemplateExtension` related to `Shopware\Core\Content\MailTemplate\MailTemplateDefinition` [F012]
    - Field `frosh_template_mail` / `froshTemplateMail` (StringField) [F013]
  - Repository operation `Frosh\TemplateMail\Services\SearchPathProvider`; operation `search` in `Frosh\TemplateMail\Services\SearchPathProvider::buildPaths` [F016]
  - Repository operation `Frosh\TemplateMail\Subscriber\FlowSubscriber`; operation `search` in `Frosh\TemplateMail\Subscriber\FlowSubscriber::getLocaleCode` [F017]
  - Repository operation `Frosh\TemplateMail\Subscriber\FlowSubscriber`; operation `search` in `Frosh\TemplateMail\Subscriber\FlowSubscriber::getSalesChannelName` [F018]
  - 2 additional DAL records omitted by the summary presentation limit.

## Plugin lifecycle


## Recommended checks

These are proposed manual checks, not executed tests or verified outcomes.

- **QA status:** PARTIAL
- **Generated / candidates / omitted:** 35 / 35 / 0
- **QA coverage:** Status=PARTIAL, Candidate count=35, Scenario count=35, Omitted count=0, Result kind=SCENARIOS_GENERATED
- **Configuration (1 checks):** Configuration field: debugMode [Q001] [F015].
  - Verification objectives: Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - Shared prerequisites: Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - Shared verification steps: Inspect whether the field is available in the test installation. | Review source-supported accesses separately before testing any value-dependent behavior.
  - Known limitations: A field declaration alone does not establish a relationship to an access path, stored value, or behavior.
- **Console command (1 checks):** Console command: frosh:template-mail:export [Q002] [F010].
  - Verification objectives: Is the declared command registered with its stated name and supported handler?
  - Shared prerequisites: Use a disposable or staging installation with synthetic data; inspect the command before invoking it. | Do not invoke unreviewed commands in production.
  - Shared verification steps: Inspect registration, declared name, and supported handler information. | Only run the command in an isolated environment after reviewing all external and destructive effects.
  - Known limitations: The report does not execute the command or establish its runtime effects.
- **Data abstraction layer integration (1 checks):** ENTITY_EXTENSION: `Frosh\TemplateMail\Extension\Content\MailTemplate\MailTemplateExtension` [Q003] [F012] [F013].
  - Verification objectives: Does the effective DAL definition include the declared extension relationship?
  - Shared prerequisites: Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - Shared verification steps: Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - Known limitations: Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.
- **Data abstraction layer integration (5 checks):** REPOSITORY_OPERATION: `Frosh\TemplateMail\Services\SearchPathProvider`; REPOSITORY_OPERATION: `Frosh\TemplateMail\Subscriber\FlowSubscriber`; 1 additional titles summarized [Q004] [Q005] [Q006] [Q007] [Q008] [F016] [F011] [F017] [F018] [F019].
  - Verification objectives: What result does the declared repository operation produce for a controlled synthetic record?
  - Shared prerequisites: Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - Shared verification steps: Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - Known limitations: Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.
- **Event subscriber (1 checks):** Event subscription: `Shopware\Core\Content\Flow\Events\FlowSendMailActionEvent` [Q009] [F008] [F009].
  - Verification objectives: Does the test installation dispatch this event to the declared handler?
  - Shared prerequisites: Use an isolated test installation with a controlled event and synthetic data.
  - Shared verification steps: Review the declared handler and its side effects before dispatching the event. | Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - Known limitations: The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.
- **Event subscriber (1 checks):** Subscriber declaration: `Frosh\TemplateMail\Subscriber\MailTemplateSubscriber` [Q010] [F014].
  - Verification objectives: Which event mapping, if any, is effective for this subscriber?
  - Shared prerequisites: Use an isolated test installation and synthetic data.
  - Shared verification steps: Review any identified handler and its side effects before dispatching a controlled event. | Inspect service registration and determine whether an event mapping is declared before triggering behavior.
  - Known limitations: No event or handler is inferred from unresolved subscriber declarations.
- **Unresolved declaration (25 checks):** Investigate unresolved AMBIGUOUS_FUNCTION_NAME; Investigate unresolved DYNAMIC_DAL_ENTITY_NAME; 2 additional titles summarized [Q011] [Q012] [Q013] [Q014] [Q015] [Q016] [Q017] [Q018] [Q019] [Q020] [Q021] [Q022] [Q023] [Q024] [Q025] [Q026] [Q027] [Q028] [Q029] [Q030] [Q031] [Q032] [Q033] [Q034] [Q035] Unresolved: [U001] [U002] [U003] [U004] [U005] [U006] [U007] [U008] [U009] [U010] [U011] [U012] [U013] [U014] [U015] [U016] [U017] [U018] [U019] [U020] [U021] [U022] [U023] [U024] [U025].
  - Verification objectives: What behavior, if any, does this unresolved declaration affect?
  - Shared prerequisites: Review the referenced source location in a development or staging checkout.
  - Shared verification steps: Identify the declaration and determine whether it affects registration, configuration, or execution. | Define any further manual check only after its meaning and side effects are understood.
  - Known limitations: The static analyzer did not resolve this declaration; no behavior is asserted.

## Unknowns and limitations

- **Unresolved declarations:** 25
- Ambiguous function name: 21 unresolved declarations.
- Dynamic DAL entity name: 1 unresolved declaration.
- Dynamic event subscription: 1 unresolved declaration.
- Unsupported xml service declaration: 2 unresolved declarations.
  - `src/Extension/Content/MailTemplate/MailTemplateExtension.php`:14 — Dynamic DAL entity name: DAL entity relationship is not a literal return value.
  - `src/Resources/config/services.xml`:8 — Unsupported xml service declaration: Prototype and conditional service declarations are not expanded.
  - `src/Resources/config/services.xml`:9 — Unsupported xml service declaration: Prototype and conditional service declarations are not expanded.
  - `src/Services/CachedMailFinderService.php`:28 — Ambiguous function name: An unqualified namespaced function may resolve to the namespace or global function.
- 21 more unresolved records are summarized by kind above.
- Summary presentation omitted 27 finding or reference items due to its display limits.
- **Presentation coverage:** PARTIAL
- Static analysis does not verify runtime registration, effective configuration, database state, compatibility, or complete business logic.

## Evidence appendix

- [F001] `fact-05392c61cdd344c9db926b0430c864420cc2778c49a66f7964ed7328d4662cb2` / `ev-f64a6f0efc7dda26ca94fe180dd77757e35eb26928b2c41037062d47541e73c7` — `composer.json`:32.  [F002] `fact-0ba692251f82443625edba9d756320a40e5a83f93ded9426fafa6ac49e192946` / `ev-8647f14866c8c47abcbe26dbe7a874ca7a458b72d2a0575c48ec4f9aa6e2c523` — `composer.json`:2.  [F003] `fact-10578c89ffe50377a59159f5dbbacddb9c6a38b782c7642d41b5d05d32ca26e3` / `ev-26712c93fa6f91b3a8f41bc08f52db68104149e6cb967ed409fa23563de0a13a` — `composer.json`:3.
- [F004] `fact-6102b670aeb2ab9c2ac14377b062d03dfd6ef4df644b27bd6965d9240c6284b6` / `ev-781b433d8cadcf0b6af437c73d8aa6b76aa006e43c161a5ff8af4292c96ff550` — `composer.json`:29.  [F005] `fact-6146e920ae4fe1965c0d1b3a6a6f8df811e061ebdba0e01f47a10fb706613547` / `ev-d3a0a2ed154338b3a90918bb88c1bcb2f6ab211e0bfa1d2e8867e98bc96aec58` — `composer.json`:31.  [F006] `fact-dc8f5971c415543e85b753030dba67c4472e21c22a37f16a28cf375490338c39` / `ev-bef2c206147f989023c2ac1fb087aebc0e0823ecfc45bc755d33aaa5d2bfb1cf` — `composer.json`:48.
- [F007] `fact-f1e34d5e23f5d34d6fb052240cdcb814bf1eb0f6d282d31c7d74d4929f4db144` / `ev-0ec8f80bd3bbda6e30f9f714ce4a5a8bf1a0e815ea148b444d63d771daa7d3d0` — `composer.json`:4.  [F008] `fact-3e475fccd9405598989bdb732f539b1ce2b11f740dc88745bf813f6dfd255458` / `ev-0fd2f288c802ba5ff8f17ddab80004cf20777c8c1b9f927912a793cc0b3f2272` — `src/Subscriber/FlowSubscriber.php`:49.  [F009] `fact-692b8194752a7d489db1f9ac3f2acb6305c240b401e663ea4885ed9392cbbb4e` / `ev-5c1b16ad381c5c9a3c455e8f218f5d6d2aac5a3b458ed8c4e06e2fa4ec558ebf` — `src/Subscriber/FlowSubscriber.php`:28–175.
- [F010] `fact-ccadd8790eba03802637be295876deb79ff2e42c3e697108e647a2a59029e339` / `ev-3da0eb119d3a0179c74c87872d2ddb84220bb254fc345e19fc55a1a166fc2f64` — `src/Command/ExportCommand.php`:17–82.  [F011] `fact-80ce784e9a37d42432441d7ad2e1b81056353bb14629da882bc99294263cd99a` / `ev-df8d3f555c133e7a3dea156b8c5050a5b303b0186b1dbcd4c8240cbc2be45083` — `src/Subscriber/FlowSubscriber.php`:165.  [F012] `fact-a8a7f8ff448307d4d76d840385e13cb14db640186a1429e656307d327e2dce45` / `ev-c9b412082a850c8e2b2334f7d321e21a9651bfdbd75b730c58a500ca13d01aec` — `src/Extension/Content/MailTemplate/MailTemplateExtension.php`:14–33.
- [F013] `fact-d9f50cedf21409c4ce3debc2b79cb86726795f13e6df7ebbc9d37b0ab1e9d0b5` / `ev-97929c9aa65901bd0630c57ff64be7e10d149ab19c4bc5e4b1d75d1199140f61` — `src/Extension/Content/MailTemplate/MailTemplateExtension.php`:20.  [F014] `fact-5d481b40392c8eb304796282cd79a87510d6f43cc43507af1c3d19f356cd0534` / `ev-eb3829f62b94254254ccc77ef04fc41d70a1dde749aeec94a360888dabc61523` — `src/Subscriber/MailTemplateSubscriber.php`:21–97.  [F015] `fact-8f141eba2adbcecb15ca0ffa02a9eef115e6cbd3d3575866107ad3ba1d6a6848` / `ev-fe44277eb32bab76ab3aa778dda7341c2c341ff0849b6ed98f166e275e6b6882` — `src/Resources/config/config.xml`:9–13.
- [F016] `fact-0be900cbd9f3cc7e83336eb4588be98991bbb441b75a72856a2f511a40d34376` / `ev-7930810a8f995cf06b5e57a991191b62dbb6cbcb2b99eee4b424f24b731fa2a9` — `src/Services/SearchPathProvider.php`:36.  [F017] `fact-91a91aafb09ac097efe4e8c74aac59e4c0bb6658e6c90069437998eda0693fa8` / `ev-52e62c2283c4df681e41f8b190b5f5f06b25b7e2f0bb224f3917ebb0eafcd0e2` — `src/Subscriber/FlowSubscriber.php`:141.  [F018] `fact-c88d77597a1691011a1d84a8f9f13f1c6c2bdc234f870ca32b5f9331b3b3ab77` / `ev-4f343ec711211b674f30177b59f3ad53c302374c498d97a6fd16a6cc081faac4` — `src/Subscriber/FlowSubscriber.php`:151.
- [F019] `fact-f17fa7cd35fb45ac5f5c9fa31777c4de366f110b311df5917454ff7f2796558d` / `ev-58175d36d51ad6c72f1521c295293ac02a47aa076deef3f16eed8c57043a6135` — `src/Subscriber/MailTemplateSubscriber.php`:54.
- [Q001] QA scenario `qa-45a979a64c0e86aa8920486ded0eaa4d`; [Q002] QA scenario `qa-452e61ab71cdf39f97e27f14a2754f2f`; [Q003] QA scenario `qa-4c4a8d606d91f851b472448c47447353`; [Q004] QA scenario `qa-2321223d1dfc47720e258200f50371ea`; [Q005] QA scenario `qa-b6465c578af07833f7049684b571d6bd`; [Q006] QA scenario `qa-ba7a900c05596456bd5c13c2ef933ac5`; [Q007] QA scenario `qa-e2a3372bb0bfdedeae24f91b6ae513a7`; [Q008] QA scenario `qa-f74ca52955dbff4a85f238e6c8d139c7`; each resolves to its original report identifier.
- [Q009] QA scenario `qa-22b16fe218c32deefc1925beef66c72a`; [Q010] QA scenario `qa-743eab58be044dc04f7a5d5be435ed00`; [Q011] QA scenario `qa-2160886bfbf98d03d5d564649bc49b22`; [Q012] QA scenario `qa-4602879107def14a66759233bf715a64`; [Q013] QA scenario `qa-483a773bc4ad16a9b4b36ff73993fbc3`; [Q014] QA scenario `qa-548dc53cd95b07cc890403979fc942e4`; [Q015] QA scenario `qa-581912592a0a64d10b8a9fdfd7c0fa81`; [Q016] QA scenario `qa-5c63aa5de8996fee35fb6adae4c38c96`; each resolves to its original report identifier.
- [Q017] QA scenario `qa-712d9c9bb56d8edf48beaceb3003bcea`; [Q018] QA scenario `qa-791dec0c5d18a2551e45e0e5a2354878`; [Q019] QA scenario `qa-8cb5c07ccc76c16a85c034e64e0eb45e`; [Q020] QA scenario `qa-9ab289e0f2a98a0828b59bce1bbe9cbc`; [Q021] QA scenario `qa-b4cefbd915e3c902bf1cf1f157caeacc`; [Q022] QA scenario `qa-b5640e8aa90e25c2e05d0f6ee148e561`; [Q023] QA scenario `qa-be1ae7c622838b3793beaca9a7d7177d`; [Q024] QA scenario `qa-c0f23ad5f7d2760e0d31220ca282453e`; each resolves to its original report identifier.
- [Q025] QA scenario `qa-daecec49fc16896d3510813800e9bb22`; [Q026] QA scenario `qa-de9b4fb8212c06ca5d097f2a6843029f`; [Q027] QA scenario `qa-e44dc195756bda20653e6b0dfe3ece51`; [Q028] QA scenario `qa-e4a9832f81e7a3c552a06fe57fedd9d6`; [Q029] QA scenario `qa-e5c1ee48eafd4bbac1e0b0dfabe88a80`; [Q030] QA scenario `qa-e7ada1f86955342d45164e6f5fc545e4`; [Q031] QA scenario `qa-ee420d1bd046b3d4574a50738c1ac2f1`; [Q032] QA scenario `qa-efa01316047b86601c230c77d8c54d55`; each resolves to its original report identifier.
- [Q033] QA scenario `qa-e016e9d635297c776942e9981ea4b748`; [Q034] QA scenario `qa-11ea3720b153e2ffc21ca61e2dfa58dd`; [Q035] QA scenario `qa-2203411bd8b6ec64ab76e7a2875ae1bc`; each resolves to its original report identifier.
- Unresolved locators: [U001] `unresolved-e669de9dd45f0623aa82fd06` — `src/Services/MailLoader/MjmlLoader.php`:84 (Ambiguous function name); [U002] `unresolved-85d1e78de957c537180b81a4` — `src/Services/MailLoader/MjmlLoader.php`:65 (Ambiguous function name); [U003] `unresolved-d74bcb0112c2133711a474e1` — `src/Services/MailLoader/MjmlLoader.php`:31 (Ambiguous function name); [U004] `unresolved-039aeb8b153be0c0f77ac99f` — `src/Services/MailLoader/MjmlLoader.php`:90 (Ambiguous function name).
- Unresolved locators: [U005] `unresolved-353de4528ecf74c5e3d188d5` — `src/Services/StringTemplateRenderer.php`:91 (Ambiguous function name); [U006] `unresolved-9d327cf49f0f366f9a15f213` — `src/Services/MailLoader/MjmlLoader.php`:81 (Ambiguous function name); [U007] `unresolved-2f8f25beec2e3f023f783170` — `src/Services/SearchPathProvider.php`:56 (Ambiguous function name); [U008] `unresolved-8c16cb7d3dda83c193f9dfff` — `src/Services/SearchPathProvider.php`:45 (Ambiguous function name).
- Unresolved locators: [U009] `unresolved-67eeece8cee6774cdf2c4494` — `src/Services/MailLoader/TwigLoader.php`:14 (Ambiguous function name); [U010] `unresolved-4d9eef9859a54a76d364e510` — `src/Services/SearchPathProvider.php`:51 (Ambiguous function name); [U011] `unresolved-9ad186c6a21fcb0c3ecc253a` — `src/Services/SearchPathProvider.php`:39 (Ambiguous function name); [U012] `unresolved-20848ec167c9d93f2dc41b4b` — `src/Services/StringTemplateRenderer.php`:67 (Ambiguous function name).
- Unresolved locators: [U013] `unresolved-d0eedcb560f05ceecebad8b3` — `src/Services/MailLoader/MjmlLoader.php`:53 (Ambiguous function name); [U014] `unresolved-2eb52b9d2aa00d79eb0b938c` — `src/Services/CachedMailFinderService.php`:28 (Ambiguous function name); [U015] `unresolved-4a299be4c8b93b2e31d909a8` — `src/Services/StringTemplateRenderer.php`:91 (Ambiguous function name); [U016] `unresolved-0186a1b50f3b97d2e60b863e` — `src/Services/SearchPathProvider.php`:31 (Ambiguous function name).
- Unresolved locators: [U017] `unresolved-ee05373b9f327bc36ef85306` — `src/Services/MailLoader/MjmlLoader.php`:94 (Ambiguous function name); [U018] `unresolved-53df95091083ec38e433b41d` — `src/Services/SearchPathProvider.php`:61 (Ambiguous function name); [U019] `unresolved-cecb47345be9c95fe9b67625` — `src/Services/SearchPathProvider.php`:57 (Ambiguous function name); [U020] `unresolved-bf7e235dbbe28404e2c89dbb` — `src/Services/MailLoader/MjmlLoader.php`:94 (Ambiguous function name).
- Unresolved locators: [U021] `unresolved-fc43c8940ac4cb413b92646b` — `src/Services/SearchPathProvider.php`:61 (Ambiguous function name); [U022] `unresolved-c29d389d21b5d8ed15d4023f` — `src/Extension/Content/MailTemplate/MailTemplateExtension.php`:14 (Dynamic DAL entity name); [U023] `unresolved-86e59eb555be0609d4bac722` — `src/Subscriber/MailTemplateSubscriber.php`:35 (Dynamic event subscription); [U024] `unresolved-390bdce352c38c96a2b49c58` — `src/Resources/config/services.xml`:9 (Unsupported xml service declaration).
- Unresolved locators: [U025] `unresolved-7c8daab70fc5619f8ed11ab8` — `src/Resources/config/services.xml`:8 (Unsupported xml service declaration).

