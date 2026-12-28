# ExtensionLens report

## Extension overview

- **Package:** werkstattl/openblogware
- **Target:** .
- **Declared version:** 5.5.0
- **Plugin class:** `Werkl\OpenBlogware\WerklOpenBlogware`
- **Platform detection:** CONFIRMED
- **Detection indicators:** COMPOSER_PLUGIN_TYPE, COMPOSER_PLUGIN_CLASS, SHOPWARE_CORE_DEPENDENCY, SHOPWARE_PLUGIN_INHERITANCE
- **Dependencies:** `shopware/administration: ~6.7.0; shopware/core: ~6.7.0; shopware/storefront: ~6.7.0`
- **Declared compatibility:** `shopware/core: ~6.7.0`
- **Labels:** de-DE: OpenBlogware; en-GB: OpenBlogware
- Metadata evidence: [F001] [F002] [F003] [F004] [F005] [F006] [F007] [F008] [F009]
- Detection evidence: [F010] [F011] [F012] [F013]
- Declared compatibility is not a verified compatibility guarantee.

## Analysis summary

- **Status:** PARTIAL
- **Stage:** SEMANTIC_ANALYSIS
- **Indexed files:** 278
- **Parsed PHP files:** 87
- **Coverage:** visited_entries=516, indexed_files=278, indexed_bytes=606051, php_files=87, parsed_php_files=87, parse_error_php_files=0, excluded_entries=100, limit_issues=0, facts=2424, unresolved_references=89, platform_facts=188, platform_unresolved=30, configuration_files=2, platform_limit_issues=0
- **Unresolved declarations:** 89
- **Analysis message:** Semantic observations were derived from the supported static subset with declared limitations.
- **Platform analysis:** Auto detection selected the Shopware analyzer.

## Functional capabilities

These are deterministic semantic observations derived from direct facts; they are not direct source facts.

- **Semantic coverage:** PARTIAL; capabilities=62, relationships=12, limit reached=no.
- **Semantic limitations:** The v4 source or platform report is PARTIAL because of incomplete or unsupported analysis input.
- **Configuration access** — SystemConfigService::set() accesses the literal key WerklOpenBlogware.config.cmsBlogDetailPage. [F014]
- **HTTP entry point** — Route on `Werkl\OpenBlogware\Controller\BlogSearchController::ajax` declares name widgets.blog.search.pagelet and path /widgets/blog-search with HTTP methods GET, POST. [F015]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader::load()`. [F016]
- **Configuration access** — SystemConfigService::get() accesses the literal key WerklOpenBlogware.config.hideAnonymousAuthor. [F017]
- **Plugin lifecycle: Plugin lifecycle hook** — Shopware plugin class `Werkl\OpenBlogware\WerklOpenBlogware` declares lifecycle method update(). Directly visible calls: updateSeoUrls, getContext, fixSeoUrlTemplate, getCurrentPluginVersion, createBlogMediaFolder, update, getContainer, ensureSeoUrlTemplate. [F018]
- **Data abstraction layer integration** — EntityRepository operation create is statically declared in `Werkl\OpenBlogware\Util\Lifecycle::createBlogCmsListingPage()`. [F019]
- **Plugin lifecycle: Plugin lifecycle hook** — Shopware plugin class `Werkl\OpenBlogware\WerklOpenBlogware` declares lifecycle method uninstall(). Directly visible calls: executeQuery, delete, getData, searchIds, addFilter, getCmsBlockRepository, executeStatement, deleteDefaultMediaFolder, getContext, deleteMediaFolder, deleteSeoUrls, keepUserData, deleteSeoUrlTemplate. [F020]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Page\Blog\BlogPageLoader::loadBlogEntry()`. [F021]
- **Data abstraction layer integration** — Entity definition `Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition` declares entity werkl_blog_entry. [F022] [F023] [F024] [F025] [F026] [F027] [F028] [F029] [F030] [F031] [F032] [F033]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load()`. [F034]
- **Data abstraction layer integration** — Entity extension `Werkl\OpenBlogware\Content\Extension\SalutationExtension` declares a relationship to definition (unresolved). [F035] [F036]
- **Service decoration** — Service `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated` decorates service `Shopware\Core\Content\Product\SalesChannel\Suggest\ProductSuggestRoute`. [F037]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1796310086AddCanonical` declares update(); statically observed operation categories: ALTER. [F038]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider::getUrls()`. [F039]
- **Data abstraction layer integration** — EntityRepository operation searchids is statically declared in `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener::onSalesChannelWritten()`. [F040]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber::onBlogEntryLoaded()`. [F041]
- **Data abstraction layer integration** — Entity extension `Werkl\OpenBlogware\Content\Extension\LanguageExtension` declares a relationship to definition (unresolved). [F042] [F043] [F044] [F045]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1559416986BlogEntries` declares update() and updateDestructive(); statically observed operation categories: CREATE, INSERT. [F046]
- **Event-driven integration** — Declares event werkl_blog_entry.deleted handled by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteSeoUrl`. [F047] [F048]
- **Configuration access** — SystemConfigService::get() accesses the literal key WerklOpenBlogware.config.enableSearchBox. [F049]
- **Data abstraction layer integration** — Entity definition `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition` declares entity werkl_blog_author. [F050] [F051] [F052] [F053] [F054] [F055] [F056] [F057] [F058] [F059]
- **Data abstraction layer integration** — EntityRepository operation searchids is statically declared in `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::updateSeoUrlForAllArticles()`. [F060]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1647338771WerklBlogEntriesUpdate` declares update() and updateDestructive(). [F061]
- **Configuration access** — SystemConfigService::get() accesses the literal key WerklOpenBlogware.config.cmsBlogDetailPage. [F062]
- **Data abstraction layer integration** — EntityRepository operation searchids is statically declared in `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::getBlogIds()`. [F063]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated::getBlogs()`. [F064]
- **HTTP entry point** — Route on `Werkl\OpenBlogware\Controller\BlogSearchController::search` declares name werkl.frontend.blog.search and path /blog/search with HTTP methods GET. [F065]
- **Plugin lifecycle: Plugin lifecycle hook** — Shopware plugin class `Werkl\OpenBlogware\WerklOpenBlogware` declares lifecycle method install(). Directly visible calls: install, getContext, getLifeCycle, createBlogMediaFolder. [F066]
- **Data abstraction layer integration** — EntityRepository operation searchids is statically declared in `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::updateSeoUrlForAllArticles()`. [F067]
- **Data abstraction layer integration** — Entity definition `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition` declares entity werkl_blog_category. [F068] [F069] [F070] [F071] [F072] [F073] [F074]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1796225072RemoveContentColumn` declares update(); statically observed operation categories: ALTER. [F075]
- **Data abstraction layer integration** — Entity extension `Werkl\OpenBlogware\Content\Extension\CmsPageExtension` declares a relationship to definition (unresolved). [F076] [F077]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1604520733DefaultBlogCategorySeeder` declares update() and updateDestructive(). [F078]
- **HTTP entry point** — Route on `Werkl\OpenBlogware\Controller\BlogRssController::rss` declares name frontend.werkl_blog.rss and path /blog/rss with HTTP methods GET. [F079]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1756141645UpdateSeoUrlTemplate` declares update(); statically observed operation categories: UPDATE. [F080]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1612160298CreatePubslihedDateColumn` declares update() and updateDestructive(); statically observed operation categories: ALTER, UPDATE. [F081]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1626760242AddCustomFieldToBlogTranslation` declares update() and updateDestructive(); statically observed operation categories: ALTER. [F082]
- **Event-driven integration** — Declares event werkl_blog_entry.written handled by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateSeoUrl`. [F083] [F047]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1796313180AddNoindex` declares update(); statically observed operation categories: ALTER. [F084]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1649322718CreateCmsPageForBlogEntries` declares update() and updateDestructive(). [F085]
- **Event-driven integration** — Declares event werkl_blog_entry.written handled by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateInvalidateCache`. [F047] [F086]
- **Data abstraction layer integration** — Entity extension `Werkl\OpenBlogware\Content\Extension\TagExtension` declares a relationship to definition (unresolved). [F087] [F088]
- **HTTP entry point** — Route on `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load` declares name store-api.werkl_blog.load and path /store-api/blog with HTTP methods GET, POST. [F089]
- **HTTP entry point** — Route on `Werkl\OpenBlogware\Controller\BlogController::detailAction` declares name werkl.frontend.blog.detail and path /werkl_blog/{articleId} with HTTP methods GET. [F090]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1736010505Tags` declares update() and updateDestructive(); statically observed operation categories: CREATE. [F091]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1604519670CreateWerklBlogCategoryTable` declares update() and updateDestructive(); statically observed operation categories: CREATE. [F092]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1605031477CreateWerklBlogAuthorTable` declares update() and updateDestructive(); statically observed operation categories: CREATE, INSERT. [F093]
- **Event-driven integration** — Declares event werkl_blog_entry.written handled by `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener::onBlogUpdated`. [F094] [F095]
- **Event-driven integration** — Declares event werkl_blog_entry.deleted handled by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteInvalidateCache`. [F096] [F047]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Controller\BlogRssController::rss()`. [F097]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1744229687TranslatableTeaserImage` declares update(). [F098]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1754398192RenameBlogEntries` declares update(); statically observed operation categories: ALTER. [F099]
- **Data abstraction layer integration** — EntityRepository operation search is statically declared in `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::getBlogCategoryIds()`. [F100]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1796297413RenameCmsElementConfigurations` declares update(); statically observed operation categories: UPDATE. [F101]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1649580844AddParentVersionId` declares update() and updateDestructive(); statically observed operation categories: ALTER, UPDATE. [F102]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1791367644NullableTranslatedBlogFields` declares update(); statically observed operation categories: ALTER. [F103]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1767122033UpdateSeoUrlTemplateToUseSlug` declares update() and updateDestructive(); statically observed operation categories: UPDATE. [F104]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1702998914SetSalutationIdAuthorToNullable` declares update() and updateDestructive(); statically observed operation categories: ALTER. [F105]
- **Event-driven integration** — Declares event `Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent` handled by `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener::updateBlogUrls`. [F106] [F107]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1621260479AddVersionIdToBlogCategoryTable` declares update() and updateDestructive(); statically observed operation categories: ALTER, UPDATE. [F108]
- **Data abstraction layer integration** — Entity extension `Werkl\OpenBlogware\Content\Extension\MediaExtension` declares a relationship to definition (unresolved). [F109]
- **Database migration** — Migration `Werkl\OpenBlogware\Migration\Migration1602739765AddTeaserImageColumnToBlogEntries` declares update() and updateDestructive(); statically observed operation categories: ALTER. [F110]

## Integration points

### HTTP routes and imports

- Route declaration `werkl.frontend.blog.detail` at `/werkl_blog/{articleId}` (GET) declared on `Werkl\OpenBlogware\Controller\BlogController::detailAction`. [F090]
- Class-level route declaration on `Werkl\OpenBlogware\Controller\BlogController`, scope storefront; class-level route declarations are not standalone endpoints. [F111]
- Route declaration `frontend.werkl_blog.rss` at `/blog/rss` (GET) declared on `Werkl\OpenBlogware\Controller\BlogRssController::rss`. [F079]
- Class-level route declaration on `Werkl\OpenBlogware\Controller\BlogRssController`, scope storefront; class-level route declarations are not standalone endpoints. [F112]
- Route declaration `widgets.blog.search.pagelet` at `/widgets/blog-search` (GET, POST) declared on `Werkl\OpenBlogware\Controller\BlogSearchController::ajax`. [F015]
- Route declaration `werkl.frontend.blog.search` at `/blog/search` (GET) declared on `Werkl\OpenBlogware\Controller\BlogSearchController::search`. [F065]
- Class-level route declaration on `Werkl\OpenBlogware\Controller\BlogSearchController`, scope storefront; class-level route declarations are not standalone endpoints. [F113]
- Route declaration `store-api.werkl_blog.load` at `/store-api/blog` (GET, POST) declared on `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load`. [F089]
- Class-level route declaration on `Werkl\OpenBlogware\Controller\StoreApi\BlogController`, scope store-api; class-level route declarations are not standalone endpoints. [F114]
- Route import declares resource `../../Controller` (attribute). [F115]
- Route import declares resource `routes/storefront.xml` (unspecified). [F116]

### Event subscribers

- Subscriber `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener` declares `werkl_blog_entry.written` → `onBlogUpdated`. Registration evidence is static and does not establish runtime registration. [F117] [F094] [F095]
- Subscriber `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber` declares No event mapping could be statically resolved. Registration evidence is static and does not establish runtime registration. [F118] [F119]
- Subscriber `Werkl\OpenBlogware\Content\Cms\DataResolver\CmsSlotsDataResolverExtension` declares No event mapping could be statically resolved. Registration evidence is static and does not establish runtime registration. [F120] [F121]
- Subscriber `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener` declares `Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent` → `updateBlogUrls`. Registration evidence is static and does not establish runtime registration. [F106] [F107] [F122]
- Subscriber `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` declares `werkl_blog_entry.written` → `onUpdateSeoUrl` (priority 10); `werkl_blog_entry.written` → `onUpdateInvalidateCache` (priority 11); `werkl_blog_entry.deleted` → `onDeleteSeoUrl` (priority 10); `werkl_blog_entry.deleted` → `onDeleteInvalidateCache` (priority 11). Registration evidence is static and does not establish runtime registration. [F083] [F096] [F047] [F048] [F123] [F086]

### Console commands

No supported findings were reported in this analyzed area.

### Scheduled tasks and handlers

No supported findings were reported in this analyzed area.

### Services, aliases, factories and decoration

- SERVICE `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition` class `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F124] [F125]
- SERVICE `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorTranslation\BlogAuthorTranslationDefinition` class `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorTranslation\BlogAuthorTranslationDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F126] [F127]
- SERVICE `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition` class `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F128] [F129]
- SERVICE `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryIndexer` class `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryIndexer`; tags: shopware.entity_indexer; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F130] [F131]
- SERVICE `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryTranslation\BlogCategoryTranslationDefinition` class `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryTranslation\BlogCategoryTranslationDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F132] [F133]
- SERVICE `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryBlogCategoryMappingDefinition` class `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryBlogCategoryMappingDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F134] [F135]
- SERVICE `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryTagMappingDefinition` class `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryTagMappingDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F136] [F137]
- SERVICE `Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition` class `Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F138] [F139]
- SERVICE `Werkl\OpenBlogware\Content\Blog\BlogEntryIndexer` class `Werkl\OpenBlogware\Content\Blog\BlogEntryIndexer`; tags: shopware.entity_indexer; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F140] [F141]
- SERVICE `Werkl\OpenBlogware\Content\Blog\BlogEntryTranslation\BlogEntryTranslationDefinition` class `Werkl\OpenBlogware\Content\Blog\BlogEntryTranslation\BlogEntryTranslationDefinition`; tags: shopware.entity.definition; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F142] [F143]
- SERVICE `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener` class `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener`; tags: kernel.event_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F117] [F144]
- SERVICE `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlRoute` class `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlRoute`; tags: shopware.seo_url.route; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F145] [F146]
- SERVICE `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCategoriesCmsElementResolver` class `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCategoriesCmsElementResolver`; tags: shopware.cms.data_resolver; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F147] [F148]
- SERVICE `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCmsElementResolver` class `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCmsElementResolver`; tags: shopware.cms.data_resolver; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F149] [F150]
- SERVICE `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogDetailCmsElementResolver` class `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogDetailCmsElementResolver`; tags: shopware.cms.data_resolver; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F151] [F152]
- SERVICE `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogNewestListingCmsElementResolver` class `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogNewestListingCmsElementResolver`; tags: shopware.cms.data_resolver; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F153] [F154]
- SERVICE `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogSingleSelectCmsElementResolver` class `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogSingleSelectCmsElementResolver`; tags: shopware.cms.data_resolver; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F155] [F156]
- SERVICE `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber` class `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber`; tags: kernel.event_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F118] [F157]
- SERVICE `Werkl\OpenBlogware\Content\Cms\DataResolver\CmsSlotsDataResolverExtension` class `Werkl\OpenBlogware\Content\Cms\DataResolver\CmsSlotsDataResolverExtension`; tags: kernel.event_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F120] [F158]
- SERVICE `Werkl\OpenBlogware\Content\Extension\CmsPageExtension` class `Werkl\OpenBlogware\Content\Extension\CmsPageExtension`; tags: shopware.entity.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F159] [F160]
- SERVICE `Werkl\OpenBlogware\Content\Extension\LanguageExtension` class `Werkl\OpenBlogware\Content\Extension\LanguageExtension`; tags: shopware.entity.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F161] [F162]
- SERVICE `Werkl\OpenBlogware\Content\Extension\MediaExtension` class `Werkl\OpenBlogware\Content\Extension\MediaExtension`; tags: shopware.entity.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F163] [F164]
- SERVICE `Werkl\OpenBlogware\Content\Extension\SalutationExtension` class `Werkl\OpenBlogware\Content\Extension\SalutationExtension`; tags: shopware.entity.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F165] [F166]
- SERVICE `Werkl\OpenBlogware\Content\Extension\TagExtension` class `Werkl\OpenBlogware\Content\Extension\TagExtension`; tags: shopware.entity.extension; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F167] [F168]
- SERVICE `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated` class `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated` decorates `Shopware\Core\Content\Product\SalesChannel\Suggest\ProductSuggestRoute`; decoration priority unknown; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F037]
- SERVICE `Werkl\OpenBlogware\Controller\BlogController` class `Werkl\OpenBlogware\Controller\BlogController`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F169]
- SERVICE `Werkl\OpenBlogware\Controller\BlogRssController` class `Werkl\OpenBlogware\Controller\BlogRssController`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F170]
- SERVICE `Werkl\OpenBlogware\Controller\BlogSearchController` class `Werkl\OpenBlogware\Controller\BlogSearchController`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F171]
- SERVICE `Werkl\OpenBlogware\Controller\StoreApi\BlogController` class `Werkl\OpenBlogware\Controller\StoreApi\BlogController`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F172]
- SERVICE `Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider` class `Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider`; tags: shopware.sitemap_url_provider; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F173] [F174]
- SERVICE `Werkl\OpenBlogware\Page\Blog\BlogPageLoader` class `Werkl\OpenBlogware\Page\Blog\BlogPageLoader`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F175]
- SERVICE `Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader` class `Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader`; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F176]
- SERVICE `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener` class `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener`; tags: kernel.event_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F122] [F177]
- SERVICE `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` class `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber`; tags: kernel.event_subscriber; abstract=no, autowire=unknown, autoconfigure=unknown; source format XML. [F178] [F123]

### Configuration declarations and access

- Configuration field `displayAuthorInMeta` (bool); labels: default: Display author in meta section below the title; de-DE: Autor in der Meta-Sektion unter dem Titel anzeigen; default value present: yes. The default value itself is omitted. [F179]
- Configuration field `displayPublishDateInMeta` (bool); labels: default: Display publish date in meta section below the title; de-DE: Veröffentlichungsdatum in der Meta-Sektion unter dem Titel anzeigen; default value present: yes. The default value itself is omitted. [F180]
- Configuration field `displayReadMoreButton` (bool); labels: default: Display "Read More" button; de-DE: "Weiterlesen" Button anzeigen; default value present: yes. The default value itself is omitted. [F181]
- Configuration field `enableSearchBox` (bool); labels: default: Show Search Box; de-DE: Anzeigen Suche Box; default value present: yes. The default value itself is omitted. [F182]
- Configuration field `hideAnonymousAuthor` (bool); labels: default: Hide anonymous author; de-DE: Anonymen Autor ausblenden; default value present: yes. The default value itself is omitted. [F183]
- Configuration field `maximumMetaDescriptionCharacter` (int); labels: default: Maximum meta description characters; de-DE: Maximale Zeichen der Meta Beschreibung; default value present: yes. The default value itself is omitted. [F184]
- Configuration field `maximumMetaTitleCharacter` (int); labels: default: Maximum meta title characters; de-DE: Maximale Zeichen des Meta Titels; default value present: yes. The default value itself is omitted. [F185]
- Configuration field `showAuthor` (bool); labels: default: Show author; de-DE: Autor anzeigen; default value present: yes. The default value itself is omitted. [F186]
- Configuration field `showCategories` (bool); labels: default: Show categories; de-DE: Kategorien anzeigen; default value present: yes. The default value itself is omitted. [F187]
- Configuration field `showTags` (bool); labels: default: Show tags; de-DE: Tags anzeigen; default value present: yes. The default value itself is omitted. [F188]
- System configuration `WerklOpenBlogware.config.hideAnonymousAuthor` accessed with `get`. [F017]
- System configuration `WerklOpenBlogware.config.enableSearchBox` accessed with `get`. [F049]
- System configuration `WerklOpenBlogware.config.cmsBlogDetailPage` accessed with `get`. [F062]
- System configuration `WerklOpenBlogware.config.cmsBlogDetailPage` accessed with `set`. [F014]
- Configuration file `src/Resources/config/config.xml` (XML) has inventory status SUPPORTED_STATIC_SUBSET.
- Configuration file `src/Resources/config/services.xml` (XML) has inventory status SUPPORTED_STATIC_SUBSET.

### Migrations

- Migration `Werkl\OpenBlogware\Migration\Migration1559416986BlogEntries` has timestamp 1559416986. Declares update=yes, updateDestructive=yes. Statically classified operation categories: CREATE, INSERT. [F046]
- Migration `Werkl\OpenBlogware\Migration\Migration1602739765AddTeaserImageColumnToBlogEntries` has timestamp 1602739765. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER. [F110]
- Migration `Werkl\OpenBlogware\Migration\Migration1604519670CreateWerklBlogCategoryTable` has timestamp 1604519670. Declares update=yes, updateDestructive=yes. Statically classified operation categories: CREATE. [F092]
- Migration `Werkl\OpenBlogware\Migration\Migration1604520733DefaultBlogCategorySeeder` has timestamp 1604520733. Declares update=yes, updateDestructive=yes. No database operation category was statically classified. [F078]
- Migration `Werkl\OpenBlogware\Migration\Migration1605031477CreateWerklBlogAuthorTable` has timestamp 1605031477. Declares update=yes, updateDestructive=yes. Statically classified operation categories: CREATE, INSERT. [F093]
- Migration `Werkl\OpenBlogware\Migration\Migration1612160298CreatePubslihedDateColumn` has timestamp 1612160298. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER, UPDATE. [F081]
- Migration `Werkl\OpenBlogware\Migration\Migration1621260479AddVersionIdToBlogCategoryTable` has timestamp 1612160298. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER, UPDATE. [F108]
- Migration `Werkl\OpenBlogware\Migration\Migration1626760242AddCustomFieldToBlogTranslation` has timestamp 1626760242. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER. [F082]
- Migration `Werkl\OpenBlogware\Migration\Migration1647338771WerklBlogEntriesUpdate` has timestamp 1647338771. Declares update=yes, updateDestructive=yes. No database operation category was statically classified. [F061]
- Migration `Werkl\OpenBlogware\Migration\Migration1649322718CreateCmsPageForBlogEntries` has timestamp 1649322718. Declares update=yes, updateDestructive=yes. No database operation category was statically classified. [F085]
- Migration `Werkl\OpenBlogware\Migration\Migration1649580844AddParentVersionId` has timestamp 1649580844. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER, UPDATE. [F102]
- Migration `Werkl\OpenBlogware\Migration\Migration1702998914SetSalutationIdAuthorToNullable` has timestamp 1702998914. Declares update=yes, updateDestructive=yes. Statically classified operation categories: ALTER. [F105]
- Migration `Werkl\OpenBlogware\Migration\Migration1736010505Tags` has timestamp 1736010505. Declares update=yes, updateDestructive=yes. Statically classified operation categories: CREATE. [F091]
- Migration `Werkl\OpenBlogware\Migration\Migration1744229687TranslatableTeaserImage` has timestamp 1744229687. Declares update=yes, updateDestructive=no. No database operation category was statically classified. [F098]
- Migration `Werkl\OpenBlogware\Migration\Migration1754398192RenameBlogEntries` has timestamp 1754398192. Declares update=yes, updateDestructive=no. Statically classified operation categories: ALTER. [F099]
- Migration `Werkl\OpenBlogware\Migration\Migration1756141645UpdateSeoUrlTemplate` has timestamp 1756141645. Declares update=yes, updateDestructive=no. Statically classified operation categories: UPDATE. [F080]
- Migration `Werkl\OpenBlogware\Migration\Migration1767122033UpdateSeoUrlTemplateToUseSlug` has timestamp 1767122033. Declares update=yes, updateDestructive=yes. Statically classified operation categories: UPDATE. [F104]
- Migration `Werkl\OpenBlogware\Migration\Migration1791367644NullableTranslatedBlogFields` has timestamp 1791367644. Declares update=yes, updateDestructive=no. Statically classified operation categories: ALTER. [F103]
- Migration `Werkl\OpenBlogware\Migration\Migration1796225072RemoveContentColumn` has timestamp 1796225072. Declares update=yes, updateDestructive=no. Statically classified operation categories: ALTER. [F075]
- Migration `Werkl\OpenBlogware\Migration\Migration1796297413RenameCmsElementConfigurations` has timestamp 1796297413. Declares update=yes, updateDestructive=no. Statically classified operation categories: UPDATE. [F101]
- Migration `Werkl\OpenBlogware\Migration\Migration1796310086AddCanonical` has timestamp 1796310086. Declares update=yes, updateDestructive=no. Statically classified operation categories: ALTER. [F038]
- Migration `Werkl\OpenBlogware\Migration\Migration1796313180AddNoindex` has timestamp 1796313180. Declares update=yes, updateDestructive=no. Statically classified operation categories: ALTER. [F084]

### Data Abstraction Layer

- ENTITY_DEFINITION `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition` declares entity `werkl_blog_author`; field storage `id`, property `id` (IdField); field storage `media_id`, property `mediaId` (FkField); field storage `salutation_id`, property `salutationId` (FkField); field storage `first_name`, property `firstName` (StringField); field storage `last_name`, property `lastName` (StringField); field storage `email`, property `email` (StringField); field storage `display_name`, property `displayName` (StringField); field storage `unknown`, property `blogEntries` (OneToManyAssociationField); field storage `salutation_id`, property `salutation` (ManyToOneAssociationField). [F050] [F051] [F052] [F053] [F054] [F055] [F056] [F057] [F058] [F125] [F059]
- ENTITY_DEFINITION `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition` declares entity `werkl_blog_category`; field storage `id`, property `id` (IdField); field storage `after_category_id`, property `afterCategoryId` (FkField); field storage `unknown`, property `blogEntries` (ManyToManyAssociationField); field storage `unknown`, property `navigationSalesChannels` (OneToManyAssociationField); field storage `unknown`, property `footerSalesChannels` (OneToManyAssociationField); field storage `unknown`, property `serviceSalesChannels` (OneToManyAssociationField). [F068] [F069] [F070] [F071] [F072] [F073] [F074] [F129]
- ENTITY_DEFINITION `Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition` declares entity `werkl_blog_entry`; field storage `id`, property `id` (IdField); field storage `active`, property `active` (BoolField); field storage `detail_teaser_image`, property `detailTeaserImage` (BoolField); field storage `noindex`, property `noindex` (BoolField); field storage `author_id`, property `authorId` (FkField); field storage `cms_page_id`, property `cmsPageId` (FkField); field storage `published_at`, property `publishedAt` (DateField); field storage `unknown`, property `blogCategories` (ManyToManyAssociationField); field storage `author_id`, property `blogAuthor` (ManyToOneAssociationField); field storage `cms_page_id`, property `cmsPage` (ManyToOneAssociationField); field storage `unknown`, property `tags` (ManyToManyAssociationField). [F022] [F023] [F024] [F025] [F026] [F027] [F028] [F029] [F139] [F030] [F031] [F032] [F033]
- ENTITY_EXTENSION `Werkl\OpenBlogware\Content\Extension\CmsPageExtension`; field storage `unknown`, property `blogEntries` (OneToManyAssociationField). [F076] [F077] [F160]
- ENTITY_EXTENSION `Werkl\OpenBlogware\Content\Extension\LanguageExtension`; field storage `unknown`, property `blogTranslations` (OneToManyAssociationField); field storage `unknown`, property `blogCategoryTranslations` (OneToManyAssociationField); field storage `unknown`, property `blogAuthorTranslations` (OneToManyAssociationField). [F161] [F042] [F043] [F044] [F045]
- ENTITY_EXTENSION `Werkl\OpenBlogware\Content\Extension\MediaExtension`. [F109] [F164]
- ENTITY_EXTENSION `Werkl\OpenBlogware\Content\Extension\SalutationExtension`; field storage `unknown`, property `blogAuthors` (OneToManyAssociationField). [F035] [F036] [F166]
- ENTITY_EXTENSION `Werkl\OpenBlogware\Content\Extension\TagExtension`; field storage `unknown`, property `blogEntries` (ManyToManyAssociationField). [F087] [F167] [F088]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber::onBlogEntryLoaded`. [F041]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated::getBlogs`. [F064]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Controller\BlogRssController::rss`. [F097]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load`. [F034]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider::getUrls`. [F039]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Page\Blog\BlogPageLoader::loadBlogEntry`. [F021]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader::load`. [F016]
- DAL repository operation `searchids` declared by `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener::onSalesChannelWritten`. [F040]
- DAL repository operation `search` declared by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::getBlogCategoryIds`. [F100]
- DAL repository operation `searchids` declared by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::getBlogIds`. [F063]
- DAL repository operation `searchids` declared by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::updateSeoUrlForAllArticles`. [F067]
- DAL repository operation `searchids` declared by `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::updateSeoUrlForAllArticles`. [F060]
- DAL repository operation `create` declared by `Werkl\OpenBlogware\Util\Lifecycle::createBlogCmsListingPage`. [F019]

### Plugin lifecycle

- Plugin lifecycle method `Werkl\OpenBlogware\WerklOpenBlogware::install` contains visible calls: install, getContext, getLifeCycle, createBlogMediaFolder. [F066]
- Plugin lifecycle method `Werkl\OpenBlogware\WerklOpenBlogware::uninstall` contains visible calls: executeQuery, delete, getData, searchIds, addFilter, getCmsBlockRepository, executeStatement, deleteDefaultMediaFolder, getContext, deleteMediaFolder, deleteSeoUrls, keepUserData, deleteSeoUrlTemplate. [F020]
- Plugin lifecycle method `Werkl\OpenBlogware\WerklOpenBlogware::update` contains visible calls: updateSeoUrls, getContext, fixSeoUrlTemplate, getCurrentPluginVersion, createBlogMediaFolder, update, getContainer, ensureSeoUrlTemplate. [F018]


## Component relationships

- Subscriber handler: `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` → `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateSeoUrl` — Declares event werkl_blog_entry.written on this handler method. [F083] [F047] Limitations: This records a static declaration and does not establish runtime execution.
- Subscriber handler: `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` → `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteInvalidateCache` — Declares event werkl_blog_entry.deleted on this handler method. [F096] [F047] Limitations: This records a static declaration and does not establish runtime execution.
- Controller route: `Werkl\OpenBlogware\Controller\BlogController::detailAction` → `werkl.frontend.blog.detail` — Controller method declares this route. [F090] Limitations: This records a static declaration and does not establish runtime execution.
- Subscriber handler: `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` → `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateInvalidateCache` — Declares event werkl_blog_entry.written on this handler method. [F047] [F086] Limitations: This records a static declaration and does not establish runtime execution.
- Controller route: `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load` → `store-api.werkl_blog.load` — Controller method declares this route. [F089] Limitations: This records a static declaration and does not establish runtime execution.
- Service decoration: `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated` → `Shopware\Core\Content\Product\SalesChannel\Suggest\ProductSuggestRoute` — Service declaration names the decorated service. [F037] Limitations: This records a static declaration and does not establish runtime execution.
- Controller route: `Werkl\OpenBlogware\Controller\BlogRssController::rss` → `frontend.werkl_blog.rss` — Controller method declares this route. [F079] Limitations: This records a static declaration and does not establish runtime execution.
- Subscriber handler: `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener` → `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener::updateBlogUrls` — Declares event `Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent` on this handler method. [F106] [F107] Limitations: This records a static declaration and does not establish runtime execution.
- Controller route: `Werkl\OpenBlogware\Controller\BlogSearchController::search` → `werkl.frontend.blog.search` — Controller method declares this route. [F065] Limitations: This records a static declaration and does not establish runtime execution.
- Controller route: `Werkl\OpenBlogware\Controller\BlogSearchController::ajax` → `widgets.blog.search.pagelet` — Controller method declares this route. [F015] Limitations: This records a static declaration and does not establish runtime execution.
- Subscriber handler: `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber` → `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteSeoUrl` — Declares event werkl_blog_entry.deleted on this handler method. [F047] [F048] Limitations: This records a static declaration and does not establish runtime execution.
- Subscriber handler: `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener` → `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener::onBlogUpdated` — Declares event werkl_blog_entry.written on this handler method. [F094] [F095] Limitations: This records a static declaration and does not establish runtime execution.

## Unresolved declarations

- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/BlogEntryIndexer.php`:52; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/BlogEntryIndexer.php`:52; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/BlogEntryIndexer.php`:52; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/BlogEntryIndexer.php`:72; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/DataResolver/BlogDetailCmsElementResolver.php`:58; AMBIGUOUS)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:43; DYNAMIC)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:44; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:56; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:56; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:56; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:57; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:71; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:116; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:183; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:183; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:233; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:235; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Blog/Subscriber/BlogSubscriber.php`:235; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:65; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:86; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:91; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:91; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:113; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:113; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:116; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:136; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:136; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:136; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/BlogCategory/BlogCategoryIndexer.php`:193; AMBIGUOUS)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php`:24; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php`:34; AMBIGUOUS)
- **Dynamic DAL entity name** — DAL entity relationship is not a literal return value. (`src/Content/Extension/CmsPageExtension.php`:12; DYNAMIC)
- **Dynamic DAL entity name** — DAL entity relationship is not a literal return value. (`src/Content/Extension/LanguageExtension.php`:15; DYNAMIC)
- **Dynamic DAL entity name** — DAL entity relationship is not a literal return value. (`src/Content/Extension/MediaExtension.php`:13; DYNAMIC)
- **Dynamic DAL entity name** — DAL entity relationship is not a literal return value. (`src/Content/Extension/SalutationExtension.php`:13; DYNAMIC)
- **Dynamic DAL entity name** — DAL entity relationship is not a literal return value. (`src/Content/Extension/TagExtension.php`:14; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Core/Content/Sitemap/Provider/BlogUrlProvider.php`:62; AMBIGUOUS)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1604520733DefaultBlogCategorySeeder.php`:40; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1605031477CreateWerklBlogAuthorTable.php`:59; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1605031477CreateWerklBlogAuthorTable.php`:62; DYNAMIC)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1605031477CreateWerklBlogAuthorTable.php`:78; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:62; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:70; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:74; DYNAMIC)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:91; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:94; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:96; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:186; AMBIGUOUS)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1754398192RenameBlogEntries.php`:18; DYNAMIC)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1754398192RenameBlogEntries.php`:24; DYNAMIC)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1754398192RenameBlogEntries.php`:37; DYNAMIC)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1754398192RenameBlogEntries.php`:50; DYNAMIC)
- **Unsupported migration database operation** — Database method call is outside the recognized operation subset. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:32; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:57; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:58; AMBIGUOUS)
- **Unsupported migration database operation** — Database operation is dynamic or has no recognized literal SQL category. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:70; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:80; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:81; AMBIGUOUS)
- **Unsupported XML service construction** — Nested service construction declarations are recorded as unsupported. (`src/Resources/config/services.xml`:74; DYNAMIC)
- **Unsupported XML service construction** — Nested service construction declarations are recorded as unsupported. (`src/Resources/config/services.xml`:83; DYNAMIC)
- **Unsupported XML service construction** — Nested service construction declarations are recorded as unsupported. (`src/Resources/config/services.xml`:93; DYNAMIC)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:35; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:50; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:60; AMBIGUOUS)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Subscriber/BlogCacheInvalidSubscriber.php`:55; DYNAMIC)
- **Dynamic event subscription** — Event key is dynamic or uses an unresolved external constant. (`src/Subscriber/BlogCacheInvalidSubscriber.php`:67; DYNAMIC)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Subscriber/BlogCacheInvalidSubscriber.php`:166; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Subscriber/BlogCacheInvalidSubscriber.php`:191; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Subscriber/BlogCacheInvalidSubscriber.php`:207; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Util/Update.php`:17; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/Util/Update.php`:21; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:95; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:108; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:112; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:163; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:184; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:202; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:245; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:255; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:265; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:268; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:297; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:301; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:305; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:364; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:400; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:400; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:405; AMBIGUOUS)
- **Ambiguous function name** — An unqualified namespaced function may resolve to the namespace or global function. (`src/WerklOpenBlogware.php`:448; AMBIGUOUS)

## Recommended QA checks

These are evidence-backed manual recommendations. They are not executed tests or verified results.

- **Overall v7 status:** PARTIAL
- **Upstream report:** contract 5.0.1
- **Upstream analysis status:** PARTIAL
- **QA generation status:** PARTIAL
- **QA coverage:** PARTIAL
- **Generated scenarios:** 100
- **Candidate scenarios:** 198
- **Omitted scenarios:** 98
- **Coverage interpretation:** SCENARIOS_GENERATED
- Limitation: Upstream analysis is PARTIAL; findings outside its supported coverage may be absent.
- Limitation: Evidence validation or deterministic output bounds omitted 98 candidate scenario(s); omitted declarations are not represented as scenarios.
### HTTP route

- **Route import: ../../Controller** — A route import declaration references ../../Controller. [F115]
  - **What to verify:** Does the effective route registry contain entries originating from this resource, and which paths and methods does it confirm?
  - **Safe setup:** Use an isolated test installation with synthetic data.
  - **Suggested check:** Inspect whether the resource is loaded and inspect the effective route registry for its resolved entries.
  - **Suggested check:** After reviewing each resolved handler and its side effects, send requests only to exact registry-confirmed paths and HTTP methods; do not derive request targets from the import declaration.
  - **Unknown:** Resource expansion and effective route registration are not established by this static declaration.

- **Route import: routes/storefront.xml** — A route import declaration references routes/storefront.xml. [F116]
  - **What to verify:** Does the effective route registry contain entries originating from this resource, and which paths and methods does it confirm?
  - **Safe setup:** Use an isolated test installation with synthetic data.
  - **Suggested check:** Inspect whether the resource is loaded and inspect the effective route registry for its resolved entries.
  - **Suggested check:** After reviewing each resolved handler and its side effects, send requests only to exact registry-confirmed paths and HTTP methods; do not derive request targets from the import declaration.
  - **Unknown:** Resource expansion and effective route registration are not established by this static declaration.

- **Route: frontend.werkl_blog.rss** — A method-level or XML route declaration records path /blog/rss; methods GET. Statically reported details: path=/blog/rss; name=frontend.werkl_blog.rss; methods=GET; method=rss. [F079]
  - **What to verify:** Does the declared route resolve to `Werkl\OpenBlogware\Controller\BlogRssController::rss` with the recorded route metadata in the test installation?
  - **Safe setup:** Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - **Suggested check:** In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - **Unknown:** A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.

- **Route: store-api.werkl_blog.load** — A method-level or XML route declaration records path /store-api/blog; methods GET, POST. Statically reported details: path=/store-api/blog; name=store-api.werkl_blog.load; methods=GET,POST; method=load. [F089]
  - **What to verify:** Does the declared route resolve to `Werkl\OpenBlogware\Controller\StoreApi\BlogController::load` with the recorded route metadata in the test installation?
  - **Safe setup:** Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - **Suggested check:** In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - **Unknown:** A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.

- **Route: werkl.frontend.blog.detail** — A method-level or XML route declaration records path /werkl_blog/{articleId}; methods GET. Statically reported details: path=/werkl_blog/{articleId}; name=werkl.frontend.blog.detail; methods=GET; method=detailAction. [F090]
  - **What to verify:** Does the declared route resolve to `Werkl\OpenBlogware\Controller\BlogController::detailAction` with the recorded route metadata in the test installation?
  - **Safe setup:** Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - **Suggested check:** In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - **Unknown:** A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.

- **Route: werkl.frontend.blog.search** — A method-level or XML route declaration records path /blog/search; methods GET. Statically reported details: path=/blog/search; name=werkl.frontend.blog.search; methods=GET; method=search. [F065]
  - **What to verify:** Does the declared route resolve to `Werkl\OpenBlogware\Controller\BlogSearchController::search` with the recorded route metadata in the test installation?
  - **Safe setup:** Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - **Suggested check:** In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - **Unknown:** A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.

- **Route: widgets.blog.search.pagelet** — A method-level or XML route declaration records path /widgets/blog-search; methods GET, POST. Statically reported details: path=/widgets/blog-search; name=widgets.blog.search.pagelet; methods=GET,POST; method=ajax. [F015]
  - **What to verify:** Does the declared route resolve to `Werkl\OpenBlogware\Controller\BlogSearchController::ajax` with the recorded route metadata in the test installation?
  - **Safe setup:** Use an isolated test installation with synthetic requests; review handler side effects before sending any request.
  - **Suggested check:** In an isolated test installation, inspect the effective route registry and compare its entries with this source declaration.
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint.
  - **Unknown:** A declaration does not establish effective route registration, accessibility, authentication, or runtime behavior.

### Event subscriber

- **Event subscription: `Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent`** — The declared subscriber `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener::updateBlogUrls` is associated with `Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent`. Statically reported details: path=src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php; event=`Werkl\OpenBlogware\Content\Blog\Events\BlogIndexerEvent`; handler=updateBlogUrls. [F106] [F107]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Event subscription: werkl_blog_entry.deleted** — The declared subscriber `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteSeoUrl` is associated with werkl_blog_entry.deleted. Statically reported details: path=src/Subscriber/BlogCacheInvalidSubscriber.php; event=werkl_blog_entry.deleted; handler=onDeleteSeoUrl. [F047] [F048]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Event subscription: werkl_blog_entry.deleted** — The declared subscriber `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onDeleteInvalidateCache` is associated with werkl_blog_entry.deleted. Statically reported details: path=src/Subscriber/BlogCacheInvalidSubscriber.php; event=werkl_blog_entry.deleted; handler=onDeleteInvalidateCache. [F096] [F047]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Event subscription: werkl_blog_entry.written** — The declared subscriber `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateSeoUrl` is associated with werkl_blog_entry.written. Statically reported details: path=src/Subscriber/BlogCacheInvalidSubscriber.php; event=werkl_blog_entry.written; handler=onUpdateSeoUrl. [F083] [F047]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Event subscription: werkl_blog_entry.written** — The declared subscriber `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber::onUpdateInvalidateCache` is associated with werkl_blog_entry.written. Statically reported details: path=src/Subscriber/BlogCacheInvalidSubscriber.php; event=werkl_blog_entry.written; handler=onUpdateInvalidateCache. [F047] [F086]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Event subscription: werkl_blog_entry.written** — The declared subscriber `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener::onBlogUpdated` is associated with werkl_blog_entry.written. Statically reported details: path=src/Content/Blog/BlogSeoUrlListener.php; event=werkl_blog_entry.written; handler=onBlogUpdated. [F094] [F095]
  - **What to verify:** Does the test installation dispatch this event to the declared handler?
  - **Safe setup:** Use an isolated test installation with a controlled event and synthetic data.
  - **Suggested check:** Review the declared handler and its side effects before dispatching the event.
  - **Suggested check:** Dispatch only a controlled event after review and observe whether the declared handler boundary is reached.
  - **Unknown:** The subscription declaration does not establish runtime registration, dispatch, order, or handler effects.

- **Subscriber declaration: `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber`** — A subscriber implementation is declared without a statically resolved event mapping. Statically reported details: path=src/Content/Blog/Subscriber/BlogSubscriber.php. [F119]
  - **What to verify:** Which event mapping, if any, is effective for this subscriber?
  - **Safe setup:** Use an isolated test installation and synthetic data.
  - **Suggested check:** Review any identified handler and its side effects before dispatching a controlled event.
  - **Suggested check:** Inspect service registration and determine whether an event mapping is declared before triggering behavior.
  - **Unknown:** No event or handler is inferred from unresolved subscriber declarations.

- **Subscriber declaration: `Werkl\OpenBlogware\Content\Cms\DataResolver\CmsSlotsDataResolverExtension`** — A subscriber implementation is declared without a statically resolved event mapping. Statically reported details: path=src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php. [F121]
  - **What to verify:** Which event mapping, if any, is effective for this subscriber?
  - **Safe setup:** Use an isolated test installation and synthetic data.
  - **Suggested check:** Review any identified handler and its side effects before dispatching a controlled event.
  - **Suggested check:** Inspect service registration and determine whether an event mapping is declared before triggering behavior.
  - **Unknown:** No event or handler is inferred from unresolved subscriber declarations.

### Configuration

- **Configuration field: displayAuthorInMeta** — A configuration field named displayAuthorInMeta is declared. Statically reported details: path=src/Resources/config/config.xml; name=displayAuthorInMeta. [F179]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: displayPublishDateInMeta** — A configuration field named displayPublishDateInMeta is declared. Statically reported details: path=src/Resources/config/config.xml; name=displayPublishDateInMeta. [F180]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: displayReadMoreButton** — A configuration field named displayReadMoreButton is declared. Statically reported details: path=src/Resources/config/config.xml; name=displayReadMoreButton. [F181]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: enableSearchBox** — A configuration field named enableSearchBox is declared. Statically reported details: path=src/Resources/config/config.xml; name=enableSearchBox. [F182]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: hideAnonymousAuthor** — A configuration field named hideAnonymousAuthor is declared. Statically reported details: path=src/Resources/config/config.xml; name=hideAnonymousAuthor. [F183]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: maximumMetaDescriptionCharacter** — A configuration field named maximumMetaDescriptionCharacter is declared. Statically reported details: path=src/Resources/config/config.xml; name=maximumMetaDescriptionCharacter. [F184]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: maximumMetaTitleCharacter** — A configuration field named maximumMetaTitleCharacter is declared. Statically reported details: path=src/Resources/config/config.xml; name=maximumMetaTitleCharacter. [F185]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: showAuthor** — A configuration field named showAuthor is declared. Statically reported details: path=src/Resources/config/config.xml; name=showAuthor. [F186]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: showCategories** — A configuration field named showCategories is declared. Statically reported details: path=src/Resources/config/config.xml; name=showCategories. [F187]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **Configuration field: showTags** — A configuration field named showTags is declared. Statically reported details: path=src/Resources/config/config.xml; name=showTags. [F188]
  - **What to verify:** Is the declared field exposed in the test installation, and what behavior is independently linked to it by source evidence?
  - **Safe setup:** Use staging and a non-sensitive synthetic setting; do not assume a default value.
  - **Suggested check:** Inspect whether the field is available in the test installation.
  - **Suggested check:** Review source-supported accesses separately before testing any value-dependent behavior.
  - **Unknown:** A field declaration alone does not establish a relationship to an access path, stored value, or behavior.

- **System configuration access: WerklOpenBlogware.config.cmsBlogDetailPage** — Source contains a statically identified get access for WerklOpenBlogware.config.cmsBlogDetailPage. Statically reported details: path=src/Subscriber/BlogCacheInvalidSubscriber.php; key=WerklOpenBlogware.config.cmsBlogDetailPage; method=get. [F062]
  - **What to verify:** What behavior is associated with this access path under controlled test values?
  - **Safe setup:** Use staging and controlled non-sensitive synthetic values without assuming defaults.
  - **Suggested check:** Inspect the access path and its callers before changing a setting.
  - **Suggested check:** Compare observations under controlled values only when the relationship is established by separate source evidence.
  - **Unknown:** A literal access does not establish the stored value or a behavior outcome.

- **System configuration access: WerklOpenBlogware.config.cmsBlogDetailPage** — Source contains a statically identified set access for WerklOpenBlogware.config.cmsBlogDetailPage. Statically reported details: path=src/Util/Lifecycle.php; key=WerklOpenBlogware.config.cmsBlogDetailPage; method=set. [F014]
  - **What to verify:** What behavior is associated with this access path under controlled test values?
  - **Safe setup:** Use staging and controlled non-sensitive synthetic values without assuming defaults.
  - **Suggested check:** Inspect the access path and its callers before changing a setting.
  - **Suggested check:** Compare observations under controlled values only when the relationship is established by separate source evidence.
  - **Unknown:** A literal access does not establish the stored value or a behavior outcome.

- **System configuration access: WerklOpenBlogware.config.enableSearchBox** — Source contains a statically identified get access for WerklOpenBlogware.config.enableSearchBox. Statically reported details: path=src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php; key=WerklOpenBlogware.config.enableSearchBox; method=get. [F049]
  - **What to verify:** What behavior is associated with this access path under controlled test values?
  - **Safe setup:** Use staging and controlled non-sensitive synthetic values without assuming defaults.
  - **Suggested check:** Inspect the access path and its callers before changing a setting.
  - **Suggested check:** Compare observations under controlled values only when the relationship is established by separate source evidence.
  - **Unknown:** A literal access does not establish the stored value or a behavior outcome.

- **System configuration access: WerklOpenBlogware.config.hideAnonymousAuthor** — Source contains a statically identified get access for WerklOpenBlogware.config.hideAnonymousAuthor. Statically reported details: path=src/Content/Blog/Subscriber/BlogSubscriber.php; key=WerklOpenBlogware.config.hideAnonymousAuthor; method=get. [F017]
  - **What to verify:** What behavior is associated with this access path under controlled test values?
  - **Safe setup:** Use staging and controlled non-sensitive synthetic values without assuming defaults.
  - **Suggested check:** Inspect the access path and its callers before changing a setting.
  - **Suggested check:** Compare observations under controlled values only when the relationship is established by separate source evidence.
  - **Unknown:** A literal access does not establish the stored value or a behavior outcome.

### Database migration

- **Migration: `Werkl\OpenBlogware\Migration\Migration1559416986BlogEntries`** — A migration declaration is present. Visible operation categories: CREATE, INSERT. Statically reported details: creation_timestamp=1559416986; operation_categories=CREATE,INSERT. [F046]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1602739765AddTeaserImageColumnToBlogEntries`** — A migration declaration is present. Visible operation categories: ALTER. Statically reported details: creation_timestamp=1602739765; operation_categories=ALTER. [F110]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1604519670CreateWerklBlogCategoryTable`** — A migration declaration is present. Visible operation categories: CREATE. Statically reported details: creation_timestamp=1604519670; operation_categories=CREATE. [F092]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1604520733DefaultBlogCategorySeeder`** — A migration declaration is present. No supported database operation category was extracted. Statically reported details: creation_timestamp=1604520733. [F078]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1605031477CreateWerklBlogAuthorTable`** — A migration declaration is present. Visible operation categories: CREATE, INSERT. Statically reported details: creation_timestamp=1605031477; operation_categories=CREATE,INSERT. [F093]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1612160298CreatePubslihedDateColumn`** — A migration declaration is present. Visible operation categories: ALTER, UPDATE. Statically reported details: creation_timestamp=1612160298; operation_categories=ALTER,UPDATE. [F081]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1621260479AddVersionIdToBlogCategoryTable`** — A migration declaration is present. Visible operation categories: ALTER, UPDATE. Statically reported details: creation_timestamp=1612160298; operation_categories=ALTER,UPDATE. [F108]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1626760242AddCustomFieldToBlogTranslation`** — A migration declaration is present. Visible operation categories: ALTER. Statically reported details: creation_timestamp=1626760242; operation_categories=ALTER. [F082]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1647338771WerklBlogEntriesUpdate`** — A migration declaration is present. No supported database operation category was extracted. Statically reported details: creation_timestamp=1647338771. [F061]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1649322718CreateCmsPageForBlogEntries`** — A migration declaration is present. No supported database operation category was extracted. Statically reported details: creation_timestamp=1649322718. [F085]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1649580844AddParentVersionId`** — A migration declaration is present. Visible operation categories: ALTER, UPDATE. Statically reported details: creation_timestamp=1649580844; operation_categories=ALTER,UPDATE. [F102]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1702998914SetSalutationIdAuthorToNullable`** — A migration declaration is present. Visible operation categories: ALTER. Statically reported details: creation_timestamp=1702998914; operation_categories=ALTER. [F105]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1736010505Tags`** — A migration declaration is present. Visible operation categories: CREATE. Statically reported details: creation_timestamp=1736010505; operation_categories=CREATE. [F091]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1744229687TranslatableTeaserImage`** — A migration declaration is present. No supported database operation category was extracted. Statically reported details: creation_timestamp=1744229687. [F098]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1754398192RenameBlogEntries`** — A migration declaration is present. Visible operation categories: ALTER. Statically reported details: creation_timestamp=1754398192; operation_categories=ALTER. [F099]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1756141645UpdateSeoUrlTemplate`** — A migration declaration is present. Visible operation categories: UPDATE. Statically reported details: creation_timestamp=1756141645; operation_categories=UPDATE. [F080]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

- **Migration: `Werkl\OpenBlogware\Migration\Migration1767122033UpdateSeoUrlTemplateToUseSlug`** — A migration declaration is present. Visible operation categories: UPDATE. Statically reported details: creation_timestamp=1767122033; operation_categories=UPDATE. [F104]
  - **What to verify:** What schema and migration-state changes, if any, occur in the disposable test database?
  - **Safe setup:** Use a disposable database initialized with synthetic data; inspect migration state and review the implementation first.
  - **Safe setup:** Never run destructive or unreviewed migration checks against production.
  - **Suggested check:** Inspect the migration identifier and supported operation categories.
  - **Suggested check:** In a disposable database, compare migration bookkeeping and resulting schema around a controlled test run performed by a reviewer.
  - **Unknown:** Static analysis does not execute SQL, inspect current database state, or establish that a migration has run.

### Data abstraction layer integration

- **ENTITY_DEFINITION: werkl_blog_author** — A ENTITY_DEFINITION declaration is present. Statically reported details: entity_name=werkl_blog_author; class=`Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition`; field(storage_name=id, property_name=id, type=IdField); field(storage_name=media_id, property_name=mediaId, type=FkField); field(storage_name=salutation_id, property_name=salutationId, type=FkField); field(storage_name=first_name, property_name=firstName, type=StringField); field(storage_name=last_name, property_name=lastName, type=StringField); field(storage_name=email, property_name=email, type=StringField); field(storage_name=display_name, property_name=displayName, type=StringField); field(property_name=blogEntries, type=OneToManyAssociationField); field(storage_name=salutation_id, property_name=salutation, type=ManyToOneAssociationField). Statically reported details: entity_name=werkl_blog_author; kind=ENTITY_DEFINITION. [F050] [F051] [F052] [F053] [F054] [F055] [F056] [F057] [F058] [F125] [F059]
  - **What to verify:** Does the isolated installation expose the declared entity and reported fields as expected by its effective DAL definition?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared entity definition and verify only its reported fields with synthetic records in an isolated installation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_DEFINITION: werkl_blog_category** — A ENTITY_DEFINITION declaration is present. Statically reported details: entity_name=werkl_blog_category; class=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition`; field(storage_name=id, property_name=id, type=IdField); field(storage_name=after_category_id, property_name=afterCategoryId, type=FkField); field(property_name=blogEntries, type=ManyToManyAssociationField); field(property_name=navigationSalesChannels, type=OneToManyAssociationField); field(property_name=footerSalesChannels, type=OneToManyAssociationField); field(property_name=serviceSalesChannels, type=OneToManyAssociationField). Statically reported details: entity_name=werkl_blog_category; kind=ENTITY_DEFINITION. [F068] [F069] [F070] [F071] [F072] [F073] [F074] [F129]
  - **What to verify:** Does the isolated installation expose the declared entity and reported fields as expected by its effective DAL definition?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared entity definition and verify only its reported fields with synthetic records in an isolated installation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_DEFINITION: werkl_blog_entry** — A ENTITY_DEFINITION declaration is present. Statically reported details: entity_name=werkl_blog_entry; class=`Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition`; field(storage_name=id, property_name=id, type=IdField); field(storage_name=active, property_name=active, type=BoolField); field(storage_name=detail_teaser_image, property_name=detailTeaserImage, type=BoolField); field(storage_name=noindex, property_name=noindex, type=BoolField); field(storage_name=author_id, property_name=authorId, type=FkField); field(storage_name=cms_page_id, property_name=cmsPageId, type=FkField); field(storage_name=published_at, property_name=publishedAt, type=DateField); field(property_name=blogCategories, type=ManyToManyAssociationField); field(storage_name=author_id, property_name=blogAuthor, type=ManyToOneAssociationField); field(storage_name=cms_page_id, property_name=cmsPage, type=ManyToOneAssociationField); field(property_name=tags, type=ManyToManyAssociationField). Statically reported details: entity_name=werkl_blog_entry; kind=ENTITY_DEFINITION. [F022] [F023] [F024] [F025] [F026] [F027] [F028] [F029] [F139] [F030] [F031] [F032] [F033]
  - **What to verify:** Does the isolated installation expose the declared entity and reported fields as expected by its effective DAL definition?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared entity definition and verify only its reported fields with synthetic records in an isolated installation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_EXTENSION: `Werkl\OpenBlogware\Content\Extension\CmsPageExtension`** — A ENTITY_EXTENSION declaration is present. Statically reported details: class=`Werkl\OpenBlogware\Content\Extension\CmsPageExtension`; field(property_name=blogEntries, type=OneToManyAssociationField). Statically reported details: kind=ENTITY_EXTENSION. [F076] [F077] [F160]
  - **What to verify:** Does the effective DAL definition include the declared extension relationship?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_EXTENSION: `Werkl\OpenBlogware\Content\Extension\LanguageExtension`** — A ENTITY_EXTENSION declaration is present. Statically reported details: class=`Werkl\OpenBlogware\Content\Extension\LanguageExtension`; field(property_name=blogTranslations, type=OneToManyAssociationField); field(property_name=blogCategoryTranslations, type=OneToManyAssociationField); field(property_name=blogAuthorTranslations, type=OneToManyAssociationField). Statically reported details: kind=ENTITY_EXTENSION. [F161] [F042] [F043] [F044] [F045]
  - **What to verify:** Does the effective DAL definition include the declared extension relationship?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_EXTENSION: `Werkl\OpenBlogware\Content\Extension\MediaExtension`** — A ENTITY_EXTENSION declaration is present. Statically reported details: class=`Werkl\OpenBlogware\Content\Extension\MediaExtension`. Statically reported details: kind=ENTITY_EXTENSION. [F109] [F164]
  - **What to verify:** Does the effective DAL definition include the declared extension relationship?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_EXTENSION: `Werkl\OpenBlogware\Content\Extension\SalutationExtension`** — A ENTITY_EXTENSION declaration is present. Statically reported details: class=`Werkl\OpenBlogware\Content\Extension\SalutationExtension`; field(property_name=blogAuthors, type=OneToManyAssociationField). Statically reported details: kind=ENTITY_EXTENSION. [F035] [F036] [F166]
  - **What to verify:** Does the effective DAL definition include the declared extension relationship?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **ENTITY_EXTENSION: `Werkl\OpenBlogware\Content\Extension\TagExtension`** — A ENTITY_EXTENSION declaration is present. Statically reported details: class=`Werkl\OpenBlogware\Content\Extension\TagExtension`; field(property_name=blogEntries, type=ManyToManyAssociationField). Statically reported details: kind=ENTITY_EXTENSION. [F087] [F167] [F088]
  - **What to verify:** Does the effective DAL definition include the declared extension relationship?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Inspect the declared extension-to-definition relationship, then verify the extension against that definition using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Content\Blog\Subscriber\BlogSubscriber`. Statically reported details: method=onBlogEntryLoaded; kind=REPOSITORY_OPERATION. [F041]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated`. Statically reported details: method=getBlogs; kind=REPOSITORY_OPERATION. [F064]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Controller\BlogRssController`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Controller\BlogRssController`. Statically reported details: method=rss; kind=REPOSITORY_OPERATION. [F097]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Controller\StoreApi\BlogController`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Controller\StoreApi\BlogController`. Statically reported details: method=load; kind=REPOSITORY_OPERATION. [F034]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Core\Content\Sitemap\Provider\BlogUrlProvider`. Statically reported details: method=getUrls; kind=REPOSITORY_OPERATION. [F039]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Page\Blog\BlogPageLoader`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Page\Blog\BlogPageLoader`. Statically reported details: method=loadBlogEntry; kind=REPOSITORY_OPERATION. [F021]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Page\Search\BlogSearchPageLoader`. Statically reported details: method=load; kind=REPOSITORY_OPERATION. [F016]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=searchids; class=`Werkl\OpenBlogware\Storefront\Framework\Seo\SeoUrlRoute\SeoUrlUpdateListener`. Statically reported details: method=onSalesChannelWritten; kind=REPOSITORY_OPERATION. [F040]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

- **REPOSITORY_OPERATION: `Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber`** — A REPOSITORY_OPERATION declaration is present. Statically reported details: operation=search; class=`Werkl\OpenBlogware\Subscriber\BlogCacheInvalidSubscriber`. Statically reported details: method=getBlogCategoryIds; kind=REPOSITORY_OPERATION. [F100]
  - **What to verify:** What result does the declared repository operation produce for a controlled synthetic record?
  - **Safe setup:** Use an isolated disposable or staging installation with synthetic records; do not change production data.
  - **Suggested check:** Review the declaring method and verify only the statically detected repository operation using synthetic records in isolation.
  - **Unknown:** Only the listed declarations and operations are represented; this is not a complete DAL schema or data-flow analysis.

### Plugin lifecycle

- **Lifecycle method: install** — A plugin lifecycle method install is declared. Statically reported details: method=install. [F066]
  - **What to verify:** What state changes, if any, occur during this lifecycle transition in the disposable installation?
  - **Safe setup:** Use a disposable installation only; lifecycle operations can alter persistent state.
  - **Safe setup:** Review all calls and external effects before triggering the lifecycle action.
  - **Suggested check:** Inspect the method and its directly visible calls.
  - **Suggested check:** In a disposable installation, observe the lifecycle transition only after a reviewer approves the action.
  - **Unknown:** The declaration does not establish that the lifecycle action runs or what state it produces.

- **Lifecycle method: uninstall** — A plugin lifecycle method uninstall is declared. Statically reported details: method=uninstall. [F020]
  - **What to verify:** What state changes, if any, occur during this lifecycle transition in the disposable installation?
  - **Safe setup:** Use a disposable installation only; lifecycle operations can alter persistent state.
  - **Safe setup:** Review all calls and external effects before triggering the lifecycle action.
  - **Suggested check:** Inspect the method and its directly visible calls.
  - **Suggested check:** In a disposable installation, observe the lifecycle transition only after a reviewer approves the action.
  - **Unknown:** The declaration does not establish that the lifecycle action runs or what state it produces.

- **Lifecycle method: update** — A plugin lifecycle method update is declared. Statically reported details: method=update. [F018]
  - **What to verify:** What state changes, if any, occur during this lifecycle transition in the disposable installation?
  - **Safe setup:** Use a disposable installation only; lifecycle operations can alter persistent state.
  - **Safe setup:** Review all calls and external effects before triggering the lifecycle action.
  - **Suggested check:** Inspect the method and its directly visible calls.
  - **Suggested check:** In a disposable installation, observe the lifecycle transition only after a reviewer approves the action.
  - **Unknown:** The declaration does not establish that the lifecycle action runs or what state it produces.

### Service declaration

- **SERVICE: `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition`; class=`Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F124] [F125]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorTranslation\BlogAuthorTranslationDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorTranslation\BlogAuthorTranslationDefinition`; class=`Werkl\OpenBlogware\Content\BlogAuthor\BlogAuthorTranslation\BlogAuthorTranslationDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F126] [F127]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition`; class=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F128] [F129]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryIndexer`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryIndexer`; class=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryIndexer`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F130] [F131]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryTranslation\BlogCategoryTranslationDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryTranslation\BlogCategoryTranslationDefinition`; class=`Werkl\OpenBlogware\Content\BlogCategory\BlogCategoryTranslation\BlogCategoryTranslationDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F132] [F133]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryBlogCategoryMappingDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryBlogCategoryMappingDefinition`; class=`Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryBlogCategoryMappingDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F134] [F135]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryTagMappingDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryTagMappingDefinition`; class=`Werkl\OpenBlogware\Content\Blog\Aggregate\BlogEntryTagMappingDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F136] [F137]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition`; class=`Werkl\OpenBlogware\Content\Blog\BlogEntryDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F138] [F139]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\BlogEntryIndexer`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\BlogEntryIndexer`; class=`Werkl\OpenBlogware\Content\Blog\BlogEntryIndexer`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F140] [F141]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\BlogEntryTranslation\BlogEntryTranslationDefinition`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\BlogEntryTranslation\BlogEntryTranslationDefinition`; class=`Werkl\OpenBlogware\Content\Blog\BlogEntryTranslation\BlogEntryTranslationDefinition`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F142] [F143]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener`; class=`Werkl\OpenBlogware\Content\Blog\BlogSeoUrlListener`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F117] [F144]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\BlogSeoUrlRoute`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\BlogSeoUrlRoute`; class=`Werkl\OpenBlogware\Content\Blog\BlogSeoUrlRoute`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F145] [F146]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCategoriesCmsElementResolver`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCategoriesCmsElementResolver`; class=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCategoriesCmsElementResolver`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F147] [F148]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCmsElementResolver`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCmsElementResolver`; class=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogCmsElementResolver`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F149] [F150]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogDetailCmsElementResolver`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogDetailCmsElementResolver`; class=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogDetailCmsElementResolver`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F151] [F152]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogNewestListingCmsElementResolver`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogNewestListingCmsElementResolver`; class=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogNewestListingCmsElementResolver`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F153] [F154]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

- **SERVICE: `Werkl\OpenBlogware\Content\Blog\DataResolver\BlogSingleSelectCmsElementResolver`** — A SERVICE declaration is present. Statically reported details: id=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogSingleSelectCmsElementResolver`; class=`Werkl\OpenBlogware\Content\Blog\DataResolver\BlogSingleSelectCmsElementResolver`; source_format=XML. Statically reported details: path=src/Resources/config/services.xml; kind=SERVICE; source_format=XML; abstract=false. [F155] [F156]
  - **What to verify:** How does the test container resolve this declared service relationship?
  - **Safe setup:** Inspect the effective container only in a staging installation; do not change production service wiring.
  - **Suggested check:** Review the declaration, source format, and any alias or decoration target.
  - **Suggested check:** Compare the effective test container with the source declaration without assuming override order.
  - **Unknown:** Static declarations do not establish effective container configuration, service instantiation, or runtime behavior.

### Unresolved declaration

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-f43d4e9038882e4016da4e93` — `src/Content/BlogCategory/BlogCategoryIndexer.php`:86 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-c6a3c6bc878929bb56480358` — `src/Content/Blog/BlogEntryIndexer.php`:52 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-ec02b4e529c1e34717e013d7` — `src/WerklOpenBlogware.php`:265 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-22aa35f1fee385e61b540cd6` — `src/Content/BlogCategory/BlogCategoryIndexer.php`:65 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-e6be94edc6ca805db34f0a5f` — `src/WerklOpenBlogware.php`:448 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-694075f2776a56b59ceb898f` — `src/WerklOpenBlogware.php`:245 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-2a9e05343fe7d1b2daa8cd18` — `src/WerklOpenBlogware.php`:301 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-8d61ba218847647e0c620b85` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:191 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-55df414bbc04cf772ebc61bd` — `src/Content/BlogCategory/BlogCategoryIndexer.php`:113 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-b59aed5b1afae50cc7c5e8f0` — `src/Content/Blog/Subscriber/BlogSubscriber.php`:71 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-3db4e789aa89e58323c20085` — `src/Content/BlogCategory/BlogCategoryIndexer.php`:193 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-a7828b150872816714a8e1dc` — `src/WerklOpenBlogware.php`:400 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-2a79ddc7f44a941ad787b223` — `src/Core/Content/Sitemap/Provider/BlogUrlProvider.php`:62 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-f3f296eea22d50292bab2275` — `src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php`:34 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-031963b15877a36e2cd93bee` — `src/Content/Blog/Subscriber/BlogSubscriber.php`:233 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-bf171ba4e9e92693d58bc861` — `src/WerklOpenBlogware.php`:255 (AMBIGUOUS_FUNCTION_NAME)

- **Investigate unresolved AMBIGUOUS_FUNCTION_NAME** — The report could not establish this declaration: An unqualified namespaced function may resolve to the namespace or global function..
  - **What to verify:** What behavior, if any, does this unresolved declaration affect?
  - **Safe setup:** Review the referenced source location in a development or staging checkout.
  - **Suggested check:** Identify the declaration and determine whether it affects registration, configuration, or execution.
  - **Suggested check:** Define any further manual check only after its meaning and side effects are understood.
  - **Unknown:** The static analyzer did not resolve this declaration; no behavior is asserted.
  - **Unresolved source:** `unresolved-effc9115dc8e22f8359bdaac` — `src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:80 (AMBIGUOUS_FUNCTION_NAME)


## Evidence references

- [F001] Fact `fact-011e2295c4d664a2346ec984f58f377cfaf78337aca1b5c0ded9a76d3ad0aef8`; evidence `ev-0ee7ed0d9c2bf101ca17d3dc21d1e79fdf641edd0dff8b9f4a3d9a37582ff838` — `composer.json`:4.
- [F002] Fact `fact-2e2fc2e379974e6b4f3f49ccc20727c854a8887de7c3c5aa64b5db4db18e4005`; evidence `ev-2f51e2eed6a1e82f7dc5e26bd489646c2aaa75332a2ceb76a4894e9dcffdc29d` — `composer.json`:5.
- [F003] Fact `fact-4dd66a27a4581074a0485d43f50c368408d3f47dc24bdef8410ba2fc863d3ef2`; evidence `ev-57fef3600b7c5ab7da9b36bc7aedb4fd141af976345c555a22ca307be4e32ddc` — `composer.json`:32.
- [F004] Fact `fact-5976787a22c9b263297ce76970b607ad3fe32e8e012be95ff8146de1422e31f5`; evidence `ev-314d4091246ae32afdf202dbc0d2ead620241fd84723e4d21f310438285c7d49` — `composer.json`:21.
- [F005] Fact `fact-5d72dd87929eaca555365af916eb013120c963a30986be08dd1943086a730003`; evidence `ev-18735c44f14fef3c4add8d4fb70461ea87e7197d751aab3dfcd26685d5a593c7` — `composer.json`:36.
- [F006] Fact `fact-75b0a1391230f2cc912f97c59007fe5eeec4da948daf2dc3bafe8a43614a3b50`; evidence `ev-afc76ad9594cddcf297ec246272e25379932a08b66326f32a0d71344f299c2d3` — `composer.json`:2.
- [F007] Fact `fact-b52c38cb68e25d65dd918ba13d5f7a5b3ee4259daa30f8842964d4b40d732050`; evidence `ev-01aae4aeab637e1e2eb52c48a8c0c8de66a56b4c9514f104cae7f01a38903623` — `composer.json`:22.
- [F008] Fact `fact-e133ef0ed2d1509d3ca039bb144f42b19532dd78a361a8e6ae9687346e261954`; evidence `ev-1c1dbd5065aff674f6b213c26954f596bfa1978d2ef28e16b9ae442fa56640d4` — `composer.json`:23.
- [F009] Fact `fact-eab6d07da5cf86e5010859f5d6d4d6805a4bfa4d77bde49a454f91f2cb0835b8`; evidence `ev-a051bf12c07220b4fb0193ea85c89ca10b3b1cdf01e01e0ccc800947226c0164` — `composer.json`:35.
- [F010] Fact `fact-1a3af7eb25a58917759fd4a12ff8bc413b584a9b29156558ab4f5c22e5389843`; evidence `ev-0c3ec91f61d15947a1d22a2063b1caa7eb8734bad7b7e274bea9c0da75e0c2e3` — `composer.json`:5.
- [F011] Fact `fact-bb4ef3fc91146466e9d7105d8db7cd40ebc2b5d70f0400c91c0a622af981fe9c`; evidence `ev-7939a84b133e7cc5bbfaa5a1103361cec1bf412d172d8ac8ed3d9af433b8eab3` — `composer.json`:32.
- [F012] Fact `fact-d6706b3fd0b1f8b7db1cd225edf3240aa0f9f09b4fbcc7cab1ca2c0c24fde77c`; evidence `ev-f3633c11230ca4fa6b65c5b0533bffb34e754c7108372bf3b471628ed25f7ce5` — `composer.json`:22.
- [F013] Fact `fact-e68728fc86364eb796fbc5e2917ca864bb2912789eff4200c60b05589adedf73`; evidence `ev-b03514987baa576be86365c052a0766d88d7baed8e98e29e04c6afb0f1ef61ba` — `src/WerklOpenBlogware.php`:37–561.
- [F014] Fact `fact-afd5259c01b2404cfd86e2de0f71712e2f73ec2781124c32f1d48b1aef1e2176`; evidence `ev-4b68047dcb637ea1d979d4e509ce2502bc2cd6fcd7b8a7500e16cb862ba17b40` — `src/Util/Lifecycle.php`:36.
- [F015] Fact `fact-8cedda143aec4f48d7d0335939278bdd3542f1e6a0b53d3c1f75b9fd46ed2e20`; evidence `ev-79a8f3d84488962a2ee2c4155ab42c4c2c2e5b3bd8458848f6215b848646de68` — `src/Controller/BlogSearchController.php`:52.
- [F016] Fact `fact-ceefd97d487d9f771bf55705882b8715038c91378717d149fa056df9d988bf46`; evidence `ev-a2fed2f18e50d77a9ebd7f8892bc7fd8859cb2d93b3a67cc9da7c1e5e98bb4da` — `src/Page/Search/BlogSearchPageLoader.php`:55.
- [F017] Fact `fact-19c77137cc76634cbb0b8c73f08f9568cca0e368c94dc7de9d704f7de8bf6258`; evidence `ev-e671d74780f77989ae69c80f2e39b84d61e02d66d705cd77a3281d710a64e99d` — `src/Content/Blog/Subscriber/BlogSubscriber.php`:180.
- [F018] Fact `fact-1f1d9c7ce8373b0b68c6dc1e6b4d383ae6f152eca09c7f0134a4b8bc4e8d5335`; evidence `ev-c38a4c08f6c4f19afc4427008d219b1664d3cd65c9d746d7f482000bd5e5a6e6` — `src/WerklOpenBlogware.php`:100–116.
- [F019] Fact `fact-433b7ec45478ce556f87547ac298abd86825e6529ba921694e0b8b4e7c6cfc44`; evidence `ev-c20fea9b7919489b22d6b48dcc6df4d265eb7aa27dbeeb111af58c08325378a7` — `src/Util/Lifecycle.php`:35.
- [F020] Fact `fact-8c57b06d83c85ab2c691d33be8433b66871eb88432e7577d4cb48e852bea0238`; evidence `ev-fcc10a65c1019368ca5e40bbffa6a9aa0bfc45ea6102637623276fffe1fc5a95` — `src/WerklOpenBlogware.php`:50–98.
- [F021] Fact `fact-f0bab281568bc69a4d3d5cf1c3368502bbdc9a3e7913be5f983db378fffeaab7`; evidence `ev-1d699d70248dda60a9b3400da41f768af20bedeb509246f31eda528f3c4e8a11` — `src/Page/Blog/BlogPageLoader.php`:94–95.
- [F022] Fact `fact-3c93030553b308dba9865ad44feb038b257991a7e74a8b08d5082dbc5614c4f1`; evidence `ev-f60f0fe37793dab042f3a7dab97d5c225051d17e12ca276ba822960caf4ad218` — `src/Content/Blog/BlogEntryDefinition.php`:61.
- [F023] Fact `fact-3d89e30be219d58504e8e3c8441676763e3e5c1c91a672d3a13d24388de29fea`; evidence `ev-98f5327f9022985ece0bc994dcbd605c568550c0d7e63509113946e60a528e95` — `src/Content/Blog/BlogEntryDefinition.php`:62.
- [F024] Fact `fact-42d742f07f3293d32d01ac0f63f9d258d8bb08068f983c2976f094087358adbf`; evidence `ev-a070973425a76deb46daf2dbc9a4f28aa952f0ff0cc1cf80882af2ec39697837` — `src/Content/Blog/BlogEntryDefinition.php`:33–90.
- [F025] Fact `fact-6305efa9026c1bd6c16b9d19b067cfc5e48e9d364a24c2fe007e6cf6e29926ad`; evidence `ev-3c6775c6dd62f5995213b26313c9b52043b54e8a97ca30ef439edbfcad98859f` — `src/Content/Blog/BlogEntryDefinition.php`:60.
- [F026] Fact `fact-80371106fe977176f7671c5b2463422a16ab485b093a20b83efc2206b9b60494`; evidence `ev-a402d0b29c007ac2634d9cce4110ba489877ba97b25e2f654f21b9d742bd5bec` — `src/Content/Blog/BlogEntryDefinition.php`:66.
- [F027] Fact `fact-b7f397fe0b1f01d176e36badd7d4b228ef432b52a553e8b197bfc9c6e858bdcd`; evidence `ev-6c0b33c797b214d38bf3a8b427f23483f033ff9bf606330a87fe9a0369062c7e` — `src/Content/Blog/BlogEntryDefinition.php`:84.
- [F028] Fact `fact-bfd04d6d6a118181bbd832e2595d1b86bffb552e397dcbc46208eddfd32bd234`; evidence `ev-4fa38a1fcf1393ea6fd03737416b77499a89d01081d19fcd8709c8d9c0ec58e8` — `src/Content/Blog/BlogEntryDefinition.php`:87.
- [F029] Fact `fact-c8fb845079d1a69ee169e540a48409406618066f4a8d90af99bb27e2f238da6a`; evidence `ev-f86d6d0ae1af8178a65a6e477e791a656cad9f9046adeacb0a4943ae27d47dfc` — `src/Content/Blog/BlogEntryDefinition.php`:80.
- [F030] Fact `fact-e42e46ee97bf3d8931f25cca77cd8cb8816d3368ed475c1c4ecbb212cac93b9c`; evidence `ev-268d36015e5f5099f75f3bceb4db4415f97977a68683b48e67c273a2ad314583` — `src/Content/Blog/BlogEntryDefinition.php`:85.
- [F031] Fact `fact-e6db672a3da9bc29b3fc522be97619e58da5b281e3af24543571f4c19b6dbcce`; evidence `ev-2090fab0bd3cf201ef639e45468796d09be17e8a5e3395e1e900778be87a8714` — `src/Content/Blog/BlogEntryDefinition.php`:86.
- [F032] Fact `fact-fc0b72e9564714eabaf0c95ad2ba5faf6cff64aed9be53e77d953f65479838e9`; evidence `ev-4a25aac7a51e2c63f209577b7fae25646cde36a02f1a7c79f8e557b6ebdaeeb2` — `src/Content/Blog/BlogEntryDefinition.php`:63.
- [F033] Fact `fact-ffcff439ca99c3047e911b1d75f1c4ff26567353a9caf2aa7c291525426ed497`; evidence `ev-5322beb112790b937b2816b2763544006c7e304db92250bd74bab40d523edad1` — `src/Content/Blog/BlogEntryDefinition.php`:65.
- [F034] Fact `fact-e5748d996f69d7e15d3b1a25ca4f5ccb0890f659e3618116ff233c8cc0e1b8c3`; evidence `ev-e96a3de38165c14fb0075fd5c66a3f8c9007d9dd3d37998b09d1be85487741d2` — `src/Controller/StoreApi/BlogController.php`:72.
- [F035] Fact `fact-89166e6ffdcfae58082994eefec82b412da992630021ed1ac4b888c5a36aaef4`; evidence `ev-b56241d2a5601f59214b2efd291bfe37d21a8d492d336d57985a90501daafffb` — `src/Content/Extension/SalutationExtension.php`:13–26.
- [F036] Fact `fact-eb55448ddb4b8884803021dea6026907808f0f6b4d8b05e001a4089606d56127`; evidence `ev-7012844ff807802026d33fc0046fb700c6eedb9e119a244cb478b727faf78a7c` — `src/Content/Extension/SalutationExtension.php`:18.
- [F037] Fact `fact-3478c19506afd3427dc1c45d29050e4a19b00ba44a21513d24a7b811e0d0376a`; evidence `ev-3f8fc94e25b948eb37d5499a40113bc8d8a3774947f9f6251d0854ad191e2610` — `src/Resources/config/services.xml`:169–172.
- [F038] Fact `fact-11bcc06b43ec8fa2b44753ab97aac372a278d4017535c7fc8551f8cff2c2b60a`; evidence `ev-dfa3cec83049e1a4c87a0e052b22b6947226643204cff9661eec365f97d72eac` — `src/Migration/Migration1796310086AddCanonical.php`:8–22.
- [F039] Fact `fact-ea80d799b9b0500c57815c2d1c0db0f31b1c061b02962235e3188e43969d564b`; evidence `ev-66310a713a05123f09f8c590678b80500e3a4b7cfc4a1e38bbb7dd735c203ea6` — `src/Core/Content/Sitemap/Provider/BlogUrlProvider.php`:56.
- [F040] Fact `fact-4517b400a6be3518ffcf6ad57a6c1c18387069279e590fa19caedd4a33ee5aa6`; evidence `ev-de7bb88233d355280c4b07e14a41cc8085d83f425c54fae5a15238a510ed63c6` — `src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:65.
- [F041] Fact `fact-b3694b95e1230b5a2ba0d9ff922922dc143f854541c4fbf843e2bd7527b40fb5`; evidence `ev-979904f9d26e99d7f0d58128af847abf4d161c67285697d9063d3ff0781cf4d2` — `src/Content/Blog/Subscriber/BlogSubscriber.php`:66.
- [F042] Fact `fact-94c9ef40ea816d0091c74e91a2353e2714272c2d15136ba502734941cddc636b`; evidence `ev-007b24e8e3a8bc206379bafb3d0f4c94c202eb236f4587b333931110357939db` — `src/Content/Extension/LanguageExtension.php`:20.
- [F043] Fact `fact-96a7c2e217fe31ac27c23b38cd3d1c09c8c577eb6e0a36ddfdcb1296f8f2291d`; evidence `ev-87b2b51a3bb3c108b1fb40ed39b84ae55ac4d12726b41f78d0294a4ab9df1a48` — `src/Content/Extension/LanguageExtension.php`:23.
- [F044] Fact `fact-ce55ba43fc8c5a24edfb092ec7cf19028b6cc5be1d229fc35ae7d6f1baac34a9`; evidence `ev-29b94723806845a83c17a509453235e6ff6e7f8334689686786046216a98fc75` — `src/Content/Extension/LanguageExtension.php`:15–34.
- [F045] Fact `fact-dd3cdd5db5ba957a88e1305e730426b8b7bd4c7a1660f872b5d9d8b947cc57c7`; evidence `ev-2c37c22dafcf1987a655de43b5c7ba882f3f085a78701c88e523a366839efd80` — `src/Content/Extension/LanguageExtension.php`:26.
- [F046] Fact `fact-dc1695466ab39156a3e310787963e5ef8226d550e78cf8993be394efd5aae553`; evidence `ev-32c4e948d7eec6db4629f32b18abf7816c4cbe948db25619dc6cd8cf147d63fc` — `src/Migration/Migration1559416986BlogEntries.php`:11–71.
- [F047] Fact `fact-74b052c24b789819687a4711c4878cecd7d72fc79be540a91e16b4ddd860ee24`; evidence `ev-e64d44fa2cafafca91764a0b8c4183f914bb5957c09a831c9238cd50f8a5834f` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:35–223.
- [F048] Fact `fact-b3b4ecc3affbd6293ca2c3d100d2bbb2804f5ba66c7e7f58e8a8f38977cb8d8e`; evidence `ev-4c4fcf14f695337eab4d5a6da952b92ed87962b0bc15e3ef7c5524e8a5eb12d2` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:63–66.
- [F049] Fact `fact-bdcd34a1501fa102724f81567d468a55b43037095af6f6fc052b8d30f3b8f91a`; evidence `ev-dbdf7d8d39a7380b35de3b1b5f54565553f1608962067eeebe04651f8a76a3ca` — `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php`:48.
- [F050] Fact `fact-0792e9f1c9fb5fc138faece75d9472081e2d8bc0b36e3b99d97de96503a844cc`; evidence `ev-35d30b468d647a45e0e2dec67cae43c590939e69068a17e6e7105854456ddcc3` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:26–68.
- [F051] Fact `fact-39b34c7e14378c55297ef94f2f4920db71a05dba3918c5fd5265bd91c8bc80a5`; evidence `ev-c0a5fc9b7eb16d9e684144ae3bb35bc61db881639441a8a8634f752b3de6759a` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:56.
- [F052] Fact `fact-6f050ce2f6056c194dd75de452cdd501caa77a89165ba15db858e50431cad729`; evidence `ev-c6ca5d2add540e20a820951e7d1ebfb0b112347d397e66f9e6cedde413094714` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:50.
- [F053] Fact `fact-979bea1de1e1d96cdf39da86eaf98e814219e3b669ecf1d73eb593af7b6e8eb5`; evidence `ev-275932eb16836c4017109e5c42f4c516089bf908b8ff53cab56082170c62923d` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:48.
- [F054] Fact `fact-9ff54e70a8b0ba78427437ef779f0433289b924db30eb39ad4bb4868ed888bb1`; evidence `ev-89915b3bc5142a180b03df85dfa6e3e30a1aba83388789d78217229b1b14726c` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:65.
- [F055] Fact `fact-ad02257bca33fd2c52d01d850e822183481fac16cbe17e064f962ff9cf7f3238`; evidence `ev-ae86eca84c1880500c19490b05709d28d355100481356759863998d31f16fac3` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:53.
- [F056] Fact `fact-b08e2fc65f1e6a58c0b4f648e8a01734973f726b54c052b57c33b1e128000370`; evidence `ev-e907f596d4b3bc3924c2daa5d442a7b5d614ebdeb33acea1f64e52a78e4c1232` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:64.
- [F057] Fact `fact-ccf929c9268346e64d968e0e5845a94a6c6c948bfdf9220ec4e821a58aaa1e81`; evidence `ev-6dbbe2bbf98dd5493e88e855ee20fecf5b52d94d7cb7f29096b490bab60aba63` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:51.
- [F058] Fact `fact-f858cc8b818cb8544982f22cd404a0561076e47dc963750f9a22927e7d15a381`; evidence `ev-7d420200b0f9bf1acdf1ddb3325e8db2f19b4732e61a33df6c1e4bae425287e6` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:55.
- [F059] Fact `fact-f9e80fad9b0c0604decb40c83f1fd0ab9daffa1e582863f12de84fd5a8cf7b69`; evidence `ev-98c51734f904f52baf55b5e4026f5e2a7f267da71c4bbe9a1ada93e1283676fc` — `src/Content/BlogAuthor/BlogAuthorDefinition.php`:54.
- [F060] Fact `fact-95497c27fbdf041c4c9065022871ac8d9814e6265c3503ace51f569cc52dd6ea`; evidence `ev-b08a8a0731fc7b57cb98b78fd1d2bc51bb5bb783d07283043fbf41244541c62a` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:148.
- [F061] Fact `fact-e8cd30e7a7537803a87c92931df04948f8321d62dd18d93286e904c6ccc8d750`; evidence `ev-716dab8653c2b3e42cc75be8eaab5878d4e2c0796e5f1a9f7e7121a4b89a8cf2` — `src/Migration/Migration1647338771WerklBlogEntriesUpdate.php`:9–56.
- [F062] Fact `fact-93a4decfd05db783eb253534a910e63dfac6952575a9373544f2318097cc07fd`; evidence `ev-d1cd6585461147f12898ecb891a094202d7b5358b61e3ff6d05a0d505864fc1b` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:201.
- [F063] Fact `fact-a258ccf9083a5f8989927ac928d98568cbf6f2c1d8b6ae699256893b194cda2b`; evidence `ev-a9f2edc3a375da0a280d556604cef3f96d4966a370dcdf3965f4a1992239dfa8` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:217–220.
- [F064] Fact `fact-1f0c90f23e5db921fbe42df5f908adee3756a41caf2ce7b0886d34e87deac5e4`; evidence `ev-61198c3d093d3c59e0ef2158ceeacf2785cd36f4493984f50a618e98ea10df93` — `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php`:82.
- [F065] Fact `fact-a663fa1d77177a71e908892fcade33e2415cfcdff9841c8add6ed1884ec985f1`; evidence `ev-bfc459f2156ec135003e40e12ede28b67db1d117dd75f45a8c838fe0f509cd1e` — `src/Controller/BlogSearchController.php`:32.
- [F066] Fact `fact-78b56f7e504edc4b6b33b3b3f68f937ad0d608979046b149156e919b50169a9e`; evidence `ev-278cc781f3fa505567ffb5af8c84c3004534dbb7d95a712cd8dc19b7c43020e5` — `src/WerklOpenBlogware.php`:41–48.
- [F067] Fact `fact-0a8abcd6885e76d4c4000e77525008b4407302c00337110af694e0dd2f002a01`; evidence `ev-56dfef2c9bedcdd14eac26399a6b66001274e7d842f19d725788a99817837873` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:143.
- [F068] Fact `fact-021c3139e6cf804ad28695515bd02842585722a256ec10b3df4b4de964c8a472`; evidence `ev-f28587c2fa8b1a356bd6e0cdb0f50e768f537e986985e23b0404ac55eba98c3d` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:76.
- [F069] Fact `fact-304cef767e190fae1f6f643becd5b21a7abdb543cd565d420d9e58aa604b6c53`; evidence `ev-8cff22e134bf099f182629600da2c5484eb3ba1ee1e86a729ba25040acf10531` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:74.
- [F070] Fact `fact-30c4fe2c065b1f1dc9578740876c4051dac69deb394741497fc8226bd074576a`; evidence `ev-226d6d14b070042d6d28622679cc129ce11d2f91915a5873ab5b8fdad9901dba` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:75.
- [F071] Fact `fact-4f371fd81b6a3231ae28d2eeeede67a27f1ed49f4516d00433a05607a4e4043f`; evidence `ev-ecddc9109ac9d82ef8dc15007337a2c8a6516a3f3755c231faf5f7deed2013d3` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:77.
- [F072] Fact `fact-5de1d30d6ca6830a99cc82c04ac95d9e94fd0f71e9707f877c5ed5f192adade3`; evidence `ev-2eea017168e75d5786f83191edc6a243b364025995859ed760c8deb9d7a81e18` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:32–80.
- [F073] Fact `fact-6b33f88c4ff49524ceeaad44d844a24ad60c2bcb80fb8c9619a1d8264cc37482`; evidence `ev-201d2abcfb5668b2c73863280dab1208250b6363d15c6318b3d284e866b7e85f` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:60.
- [F074] Fact `fact-9f26b64dbe713cf3ad9b2a30a7308fb2f3fa03ff3a7e70f1b1a385132dea4ee7`; evidence `ev-d1e0c7f9a8736615a556d4e072e7caea6743f56ccea49ec787ac05ab0f6a40da` — `src/Content/BlogCategory/BlogCategoryDefinition.php`:54.
- [F075] Fact `fact-f09445d80790bca077fd99192e3ca15062a0eeb05eb0b51b95f85d333aeea4f6`; evidence `ev-8183495c5a4a5b408ca8874d9695e95a9eb49c724ba1d37bfefd0871abef3912` — `src/Migration/Migration1796225072RemoveContentColumn.php`:9–23.
- [F076] Fact `fact-8147a5191115a30f929677ca8bb02d89062e558f0d1041c052ca54d35e03634b`; evidence `ev-fb070dabf6ab3ebe9ab8fa8674b85fe5c5d08868df4a7999f8a4cd590ad44b62` — `src/Content/Extension/CmsPageExtension.php`:17.
- [F077] Fact `fact-cc9662d74609b6db476ee2f04f93d52d31bfcf1a5c9219b09a7fcd5c332043fa`; evidence `ev-72342c5bae2a68eb02a6953ec382ef0bd309967156472f2611483285b8a28852` — `src/Content/Extension/CmsPageExtension.php`:12–25.
- [F078] Fact `fact-70e794e19ad945073ad58201c7d611f0e8a20255c3962b646942546554dc97a6`; evidence `ev-a9bc824f87fd397b11c7d68d19c1b740ec4ffa66df42aa682a936ef336dce509` — `src/Migration/Migration1604520733DefaultBlogCategorySeeder.php`:14–72.
- [F079] Fact `fact-5b762259077fd8587f2833b964df8025e4b049e8fff396d4b985a31685c84fff`; evidence `ev-ffea5034875d91efc64f66e88a6a174fa6506d6901d1915057e5e8c4ab41433d` — `src/Controller/BlogRssController.php`:41.
- [F080] Fact `fact-16b2bae73793b9f69e7e89fd560a2828387dcc761fc25776ab5992fc1aa902bb`; evidence `ev-b1df832136fc5913bfdb41c441dd9d819baeabad930ceb5d59bd6771f22a1d98` — `src/Migration/Migration1756141645UpdateSeoUrlTemplate.php`:9–26.
- [F081] Fact `fact-88342770f383d5140c9c07348085274746eb6eec18df832b04da43427e94b7b6`; evidence `ev-7d60468ec90846a4311ef364a724b9d9c4a8391222d63c73b4729d13dccb19da` — `src/Migration/Migration1612160298CreatePubslihedDateColumn.php`:9–36.
- [F082] Fact `fact-615c7cf39aeceb64aeaed451e0b53042c3f11a31bffa64c09baa5d52825b1b15`; evidence `ev-8537d3f381f39d3bb48392861abc97aa5b1d0979a2c7b93196bbca5f31d0cd2d` — `src/Migration/Migration1626760242AddCustomFieldToBlogTranslation.php`:9–27.
- [F083] Fact `fact-6b63a2f987c7e194d86c15a947d4a9a5943444a4af97b01e94d7840c216de40e`; evidence `ev-60a755fcb6a88abf6e0253377cbb2432917be08a1d457c19f795d90242aa956c` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:59–62.
- [F084] Fact `fact-0ffde9f455b1f6a5125fb7719e661aa5690cc5e625a622bd5a75c5204a79c39e`; evidence `ev-9425048ebfde519a1ddd2c0c8fa496e971bd52ef62e17b8c84b0c2f2e7f374b4` — `src/Migration/Migration1796313180AddNoindex.php`:8–22.
- [F085] Fact `fact-cddb2189b9d36298e7e3dc5db1dd55e7b3fe25e46d5871b7511f7b94e7c502d7`; evidence `ev-8a443ee8408c7d341c9032a1f11c866daff52edd59cf8bdadd1d3aae6d26566b` — `src/Migration/Migration1649322718CreateCmsPageForBlogEntries.php`:18–224.
- [F086] Fact `fact-e82030fc80a7cb147fbdb9f593737933c8d747c699707d80cddea2212fde3ccc`; evidence `ev-46cf361a275cc1113ac1dc500003deb4b5c22c1b909c562076863e69d633079a` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:59–62.
- [F087] Fact `fact-1ee27a5a8436e94a60dd757ad5e92752997f2396038326d11478aee5f8af9224`; evidence `ev-18a4c58175d578ca4ccc2b9ae95d6de868b5d4ca8109ee440f6e1f6806f7e06b` — `src/Content/Extension/TagExtension.php`:19.
- [F088] Fact `fact-64264201e38d4ccaf0a1c5bc9c0ad378f171df3bed720eb31bd2db99504a6037`; evidence `ev-00ce38e38b1fb1c93ea2ba70ef5f63862cfcb570ad5bab45ba58ccafeb9e63a6` — `src/Content/Extension/TagExtension.php`:14–27.
- [F089] Fact `fact-6254baf5d8c1c3634c91acfd526715d2c2b8aef54e2e7e271004cbd495595af2`; evidence `ev-4127249cfc6142229081804183f924d59d541162ee24c7ec40fcd740370ec1f3` — `src/Controller/StoreApi/BlogController.php`:32.
- [F090] Fact `fact-6f93b7d4aee6d32a54021bfedc7f903ab0e4994db578bfa15a97b1a4f5564f60`; evidence `ev-e332052142b5a6d9aac3b87400fc4de805a1acae78c70011cc17377066738c6a` — `src/Controller/BlogController.php`:29.
- [F091] Fact `fact-39b58093c9247379a02fd4a03577297b9fe4f83ee4d47adf5a6d584e7377a8a5`; evidence `ev-13c93205804a2a4d7acf597825d749836eefa50e1eed0f5716159fc67e7fc64d` — `src/Migration/Migration1736010505Tags.php`:9–35.
- [F092] Fact `fact-51d72d365de62f1ccf4d307f669f09403d46b749ebc3e556baa22c1b2d529b85`; evidence `ev-272591152e4bbf88b43c9d37d3acdd517a54b391563d9e99fbfe74822c1e66e7` — `src/Migration/Migration1604519670CreateWerklBlogCategoryTable.php`:9–67.
- [F093] Fact `fact-505b02cc548b0e7522c8242675d634e93a44e6b32744c7f025ec22315bc7e049`; evidence `ev-a0ea03f1b121aa771a0120985e3262416008aeee6501c4273daed73cd8cf5c9d` — `src/Migration/Migration1605031477CreateWerklBlogAuthorTable.php`:12–87.
- [F094] Fact `fact-55832d1e075b1a20cb85e748663f20d5b26758a335fce4de1087c36f47c1655d`; evidence `ev-c53e77ed2eb9dcd0c22865fcbf0cbd2f9338333b27d5f67f8fb813ac8f907f79` — `src/Content/Blog/BlogSeoUrlListener.php`:11–28.
- [F095] Fact `fact-98a6f0406082b4017add25f7b25c2bff3d087bd1038fd2762bc40b9b8f63edb7`; evidence `ev-9961d5cceca09724a299ff2008f7f2c57cff67a5a7bd020e58320b367309d9e5` — `src/Content/Blog/BlogSeoUrlListener.php`:20.
- [F096] Fact `fact-7442035db7d9bba445839a7cef5253a822187f76f327168dbee5125d6da93070`; evidence `ev-994d73423c752d225d860bfa5c2e195d3cb721a32cd94c444d11e14d540572b6` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:63–66.
- [F097] Fact `fact-05144ab2926b4db0815b8697f115cb876737d886327330756ab5e843127a53fc`; evidence `ev-48312f53751913193befadb70855a06e95006c4a75fe66be783fe3011c5122f2` — `src/Controller/BlogRssController.php`:54.
- [F098] Fact `fact-707cb1b7643ef9d00f9e4bdd691799a4db3a2b653aacebbd20d8a8843f839bef`; evidence `ev-417b0803a0fc1618bec2f771d8d2413bfb8dc12d16bb01a3a272caf918ef13d3` — `src/Migration/Migration1744229687TranslatableTeaserImage.php`:11–55.
- [F099] Fact `fact-e09b3ac8c992259775287f5e427aabaf30c9723a5c28c8f89641b76e53c7a195`; evidence `ev-25f8e8ee5b5ad65953acd4446fb799bf37247c87a01626f56f30198e6d6a1844` — `src/Migration/Migration1754398192RenameBlogEntries.php`:9–63.
- [F100] Fact `fact-d3e75c78bd0e1813fa95f2f3be5bc12b5effd22e7f6c185d5e0be093ae818bad`; evidence `ev-cddea4f5a54d173dddddeff3c8becef5462e56e7749ae3d099503e20046a0146` — `src/Subscriber/BlogCacheInvalidSubscriber.php`:180.
- [F101] Fact `fact-7427af9ad327fe4acd0da9c6b22f327e1a3c6b5147197e09855c58b9e35d64e9`; evidence `ev-7f0e2577969ce414fac5a888dc88506c33e95b10e1cf3b94a34d46c96730600b` — `src/Migration/Migration1796297413RenameCmsElementConfigurations.php`:9–88.
- [F102] Fact `fact-9d9b37a0d153f7acc3217c372f763f3abe64dabc2888dab8dbf3b43a28c6c935`; evidence `ev-4433c06b5873a02407a12d497add2b17de0dca1eaad62bce01f619e034796847` — `src/Migration/Migration1649580844AddParentVersionId.php`:10–45.
- [F103] Fact `fact-28e6ead6ecbcbbc2b01749528b9a79b16a9fc1f756f229eb96d567435a765040`; evidence `ev-3cf52cae341addc3d702215c40708b153226a4694eeb6cde6c4ed4c0278cb70f` — `src/Migration/Migration1791367644NullableTranslatedBlogFields.php`:9–29.
- [F104] Fact `fact-1b664a9c413fa2f39f957d67f5127fdacc7207c0d8fa37979f9c08b2baac1b8d`; evidence `ev-40b6b006a8e260684d92fd79f1470b82818904ff3b567d557dd30b32de211c6c` — `src/Migration/Migration1767122033UpdateSeoUrlTemplateToUseSlug.php`:9–47.
- [F105] Fact `fact-e49503689e8e39aab7ac5df7f42bd6a1dcdc98ca484af38ded8fb3010c604cb8`; evidence `ev-7889569ccb6f54087b930ed1feeb3dbf6940010902f0e23eeea7d971442cc03d` — `src/Migration/Migration1702998914SetSalutationIdAuthorToNullable.php`:9–27.
- [F106] Fact `fact-45a7d646389311948b608b9bddb5d0b987d6a85c5fd7389dea7c035e39fbde96`; evidence `ev-47079fccbf760bd5335350d3f7106e1e6c8b674f4bacc6e67e88d7cd5b39b8ed` — `src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:20–73.
- [F107] Fact `fact-a207573173fb64b9bd0aabdb5cf181c72baaafbe7dfe2b8bb31015d9e4ce062f`; evidence `ev-decb944bd47fed7e27e52229050f48c2e0af486f8fe4f89100f707d444d2a3c0` — `src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php`:34.
- [F108] Fact `fact-b0ea4cff79ff389c35e312691ddc454a0b3088bb0ef8ddb5eae99cc03cc6994b`; evidence `ev-37732c2a27d796c74c586a8f525bfbc501d4ef9b0a6efde92cd97d4db568f0bc` — `src/Migration/Migration1621260479AddVersionIdToBlogCategoryTable.php`:10–76.
- [F109] Fact `fact-7f5d636c59c92f7047189b3d7fc7a15b872cc28e9165ffbbdc46f8424d2dd557`; evidence `ev-8d599cf2f754d893493f7d0e9d7bafb89703501b324706ce768bc3c164137c11` — `src/Content/Extension/MediaExtension.php`:13–29.
- [F110] Fact `fact-1e9646de19eea40dee87d654451b006a7e2b61766ea0d1602026741cfa646301`; evidence `ev-06ad372b1f0cea0cdec6224b8a7914269eb5e405ffb75a9567f1ec19f510a92b` — `src/Migration/Migration1602739765AddTeaserImageColumnToBlogEntries.php`:9–32.
- [F111] Fact `fact-36352305628d19747b1368eef8e73d09e0ac3cdee007f082026e9d4d6e18ef48`; evidence `ev-8158d9424e39f4dbbc6c731318b5a86a91e7b6a2b9814e1ef3f3b2dba6dea1bc` — `src/Controller/BlogController.php`:15.
- [F112] Fact `fact-69cbca80215cc2fdd1427d687b329adc4f41dfd305c10ce7ec2c276fc4eff6f8`; evidence `ev-d65c33bc201ad49f5b4bdd9e802f845ff97b0c9a6302793386e99d0b94eef309` — `src/Controller/BlogRssController.php`:21.
- [F113] Fact `fact-2859395013863ca674287c385d0816b50307783eca5d701a07bfe19f67bd653d`; evidence `ev-37224384659e92e1afdb6e012968d4e3640e88816aa627c1948799ac47038891` — `src/Controller/BlogSearchController.php`:16.
- [F114] Fact `fact-13f5ea6b135d0715be89d4db36a874135d543fbbe571a2f759113707c0feacb2`; evidence `ev-3d332a8e52fd1a9121cecf44ec814355027d54e3f42a72d46bd7e1a18832dfd8` — `src/Controller/StoreApi/BlogController.php`:17.
- [F115] Fact `fact-ef75274c13ed0971c4f10af9d63e000602f9f2d63e4d940f260884a6dc40aa5b`; evidence `ev-ada368103277cb9f2dce2b6f2b5944ed233acff42b4ba9b8d433fcf482d5087a` — `src/Resources/config/routes.xml`:1–10.
- [F116] Fact `fact-8f68535bc8f5fc3964a212516f0e20d4d5a45c9cda4dfdc0623b727df7407dad`; evidence `ev-ccc20d1ba6896a04f7ea02939b42c5a2c9e858265da5b4dc158e2bce9addeb54` — `src/Resources/config/routes.xml`:1–10.
- [F117] Fact `fact-2868dfc93c7796300c098eacdf7de91e3d9ec1f303b8b50efa5354838bb21c01`; evidence `ev-bb4654b32b53756ac50fa6af6879876c12b6ddb2fcf3caec8109402287219c32` — `src/Resources/config/services.xml`:146.
- [F118] Fact `fact-23c7e0278f39ca1a11a2530ba2858a69a0caca2ccf0f8743042d1d234d7f24f2`; evidence `ev-3b6de753b1ce9b1133a188ae70acc10ccaf81a34cd76259636d1c6d412c2892d` — `src/Resources/config/services.xml`:199.
- [F119] Fact `fact-c27220bc6e0869344181cae3bb44868cfcf262fe81d31226fe99327807b0b608`; evidence `ev-d127483f3ecbda57e07e8c6eb5855dcc6d92698b1ae5a6fde8503f32017293bc` — `src/Content/Blog/Subscriber/BlogSubscriber.php`:29–237.
- [F120] Fact `fact-7ec234a5f73a592126438841023e5d8c59c341458cacbaf93f69e6157da0ff30`; evidence `ev-6871049f49a7ac61fd8438caf5a7ce3f2abe9972e8ccddf4d7988589657e10cd` — `src/Resources/config/services.xml`:106.
- [F121] Fact `fact-9a4b6bb5fe4c3d73a5cb5a1560b31daf0414abd9863a336beca2c2f9ccb41585`; evidence `ev-02e11d5837fc0804f40538688100ab11c7a7ab489d64d0faed2b44c3711ba955` — `src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php`:15–64.
- [F122] Fact `fact-a6513bb7a55a139378cc4de8723ad2140f5f848bf9fdd5c51d3dd4b6e52d9dc8`; evidence `ev-980e78d430fa867298466c2ba4e76ab2d7e339395ba9ac3b1b123e2e8b37a2dc` — `src/Resources/config/services.xml`:192.
- [F123] Fact `fact-c49cb19ee1ce089ff49535c488793cace297fe1f795cdab7e97e96e618bc0565`; evidence `ev-7ca08ed0e3c612914de52bbb7a412a7065ec0f6f6b5c991c47a3a791487387b6` — `src/Resources/config/services.xml`:210.
- [F124] Fact `fact-7bed1e26e4789ea162d52ef1fe28b15e7e124661e63725b69237e79717d0d232`; evidence `ev-0dde717920d9bb1595460ca5e9c049e039ce05a2a544b7a0ecbfd133e0eecdbe` — `src/Resources/config/services.xml`:32–33.
- [F125] Fact `fact-f9224ddcdc7e4f914c9c50c7657541f3a166f1ace925b8afa55fd11c7b99d62c`; evidence `ev-6c1c81ec5b9a14d20eb01f69a3ceb3ba0b20ebc20b1bb3a39a6c5055d1617b23` — `src/Resources/config/services.xml`:33.
- [F126] Fact `fact-72da7a6a1a59b1c600ee2cf3e323ebd86c99d44df798f9d11812e2f50a14e1bc`; evidence `ev-fbab5113083546dc21434dc8c6072d7d347687be4af78212fb741a4bbedf3605` — `src/Resources/config/services.xml`:36–37.
- [F127] Fact `fact-d3117f0bbc00fff87c2de75cead2deb154962af7243179070586b40552f3f42c`; evidence `ev-1e47694c0892ee779abf88a03d10d9edcbf7e8203f5a590fd4609f17f244c1c4` — `src/Resources/config/services.xml`:37.
- [F128] Fact `fact-ab5996a8c0a63d2ca6f3a75cdde28732961ccb92d06badaf253e3a6f031f36b5`; evidence `ev-2d9dd353d1acc06bbb0c36c2740d70225da42731736166c2517f45732a886674` — `src/Resources/config/services.xml`:16–17.
- [F129] Fact `fact-f71b2b018d8eb4ef8601a49cee708a39e7bfc3d5183faba6e268dc47c27c2b39`; evidence `ev-255897984d1805850b6347df92035600c39fb8d4a9f0e17bc6387565cda8fe0b` — `src/Resources/config/services.xml`:17.
- [F130] Fact `fact-15184b62c324c4664be9e1410cf9917e2cf7123eb84e353ea31503c73fbb996d`; evidence `ev-12f58718b75c851c619ce3245a82119b28b5beb2e6fcad7ea0cb1ce3ed3e6e32` — `src/Resources/config/services.xml`:149–158.
- [F131] Fact `fact-9b7ab671c51e53f375de03a8354a088db26c14dc6c14b58dbb804c1d73443bac`; evidence `ev-e95f9f5957920b0b674a78ff5dd269e967e0b89e51e7cf5e8ec23fcd690fbb27` — `src/Resources/config/services.xml`:158.
- [F132] Fact `fact-35d95c2f09a20cf201272509cdb1101b77c317c14f84d5eca3874f36abb314b8`; evidence `ev-5d589d904d4f29136d1e7deef0a5a90a8f43dae83bb028c4d7e2f6258cef8ed7` — `src/Resources/config/services.xml`:21.
- [F133] Fact `fact-608f23e46d079f3f63c33e60ba80671cfd40a44ccef6916e7686b18dcdd05c20`; evidence `ev-32d21a051e978bb5a00efb625d239e9644625b4ba715f4d30361b1b534f5a968` — `src/Resources/config/services.xml`:20–21.
- [F134] Fact `fact-3a2763c4d9d034c6b540ee13b66f5270e9b3d5b147ef16de2b6d30f4ca09ddd0`; evidence `ev-ea8075665477b6e958d18f3354e7c0fd5749c07b065c3b40cee9aa65743e40e0` — `src/Resources/config/services.xml`:24–25.
- [F135] Fact `fact-e0bbbef82d57aa20f2b792d875460ae689578a72982fec2024e89a193ae704b4`; evidence `ev-5ce4fab3ca27748bf4a133809135c5a8842d4935f069d1bc5de852674b3fbdec` — `src/Resources/config/services.xml`:25.
- [F136] Fact `fact-3a88fb7fa437c97f4ccda4c99741febab07d48762305e8ab79534c2e146b7659`; evidence `ev-8f7e80dbf975f8c782b08467d3ab5466dc2b1a40fc46217ffe71fb2679fbf29c` — `src/Resources/config/services.xml`:28–29.
- [F137] Fact `fact-57bc2e513f8d0e8e2b1a252eb7eb58731a6b3cbff21f670fb3703427bf562736`; evidence `ev-a72fc9d3d1ffce8c59082626c7cccb30f46b279be58ce4b7567a1ccc5b7c07c7` — `src/Resources/config/services.xml`:29.
- [F138] Fact `fact-0f6dce85bca74a5392e9c9700d2423f1e4905f1371c0111c2847317be98693ac`; evidence `ev-c08ab58095577110cf81a99c2bc1c4e872261c8c6227bcb7ec7ca082e5507143` — `src/Resources/config/services.xml`:8–9.
- [F139] Fact `fact-d2c7691ce9a2d09e5d1c06bc8b9bb86b50da712ae0d3af1b5f149009332ac05e`; evidence `ev-343278690afe91cf08eff1de76fd1882d0f7a97aeeee7c7b9b5609e670d7ab0c` — `src/Resources/config/services.xml`:9.
- [F140] Fact `fact-5583a1bf6bce60dcca1346a1507a0f4376ea5be3b3a1ae23ff7c9e63cb638fc9`; evidence `ev-1bf6b377f7cd815aa1b58c3d7aa3bd40c9fdfb6c10c67fa8060d8affd0c478ce` — `src/Resources/config/services.xml`:166.
- [F141] Fact `fact-a221472c26a314afa1246c3c7b1d4ecd19eeec0cf04e3a0189f1c5447a5f2f02`; evidence `ev-b65927a1a5d9d8fb122f7777a2377870aa89373a8791fa28d68d20f6704fba4c` — `src/Resources/config/services.xml`:161–166.
- [F142] Fact `fact-676c86ed63535db26e8e923d1a102c7e4d98926cdf5e08ae37d2ec98ae7ea4da`; evidence `ev-534b67534e5799149f7f44098dc1aa78f098891a79c4f4144af0bfc62d4a714c` — `src/Resources/config/services.xml`:13.
- [F143] Fact `fact-d01fb21c3722faa08cdb9abd897bb97bf7705fb436c822bb7ecb80eed87bf64a`; evidence `ev-8694a6a9347b4782b19a6328af495844e99825fb03ac1e7ddb5513855e9fd60b` — `src/Resources/config/services.xml`:12–13.
- [F144] Fact `fact-640906397b66ea0b70b1cbdaa8a439bb764280eb728efd2f56b3e3b7bbc4f835`; evidence `ev-f459cbca4f2ca8bf317530580b1c077aae462dd426d9ac4d18d693aea2b7da17` — `src/Resources/config/services.xml`:143–146.
- [F145] Fact `fact-94b814ce527596ed72a5f8d18b2b63465d700137e7ce518df6a8458e8a815391`; evidence `ev-b581b0371feec112b6031765c5f799701c565cf776b9ed7aadeb6f61e0897db9` — `src/Resources/config/services.xml`:140.
- [F146] Fact `fact-c1f6480c7efbf37dfbdeca1508bd9b294bfd7e2c8058818fee23a41735ec4547`; evidence `ev-32d4eb82e8237214a4c2f3ac01a2122243a7d15888e12caf4fa0b8a6829626c8` — `src/Resources/config/services.xml`:137–140.
- [F147] Fact `fact-69888f86f7444e4d1a68151f4e4e7bc3ec1975729fadb875ccb6b6011cd2eb63`; evidence `ev-658f6e826bdb819e2cd65b1e81410557b9386511524a51dc78dc689e2a04787d` — `src/Resources/config/services.xml`:113.
- [F148] Fact `fact-9af6053e1f39f9433003e3c8f7ee3bdcc55bdbedd5578d975a42dbb7634450e2`; evidence `ev-bc620994b9b8284617c36d97c1679d01a838aceeeba82e9ab8513186ac693888` — `src/Resources/config/services.xml`:110–113.
- [F149] Fact `fact-3315ea47b399b1db900d8939b8d1d528d5ab08cc99610a461cd94bf5a6c69df9`; evidence `ev-31a64b2fe2b5ad7a7905b82aa85aa8de6844264ef51b2079adbd540a88776c11` — `src/Resources/config/services.xml`:119.
- [F150] Fact `fact-5a40e3e3eedb9ce2e8415325e6856f3b928207537a9915549ee6314842ad551c`; evidence `ev-44423933fc445ddb45959fc15b1115c622c06547c9210b61fd75be5ad02506af` — `src/Resources/config/services.xml`:116–119.
- [F151] Fact `fact-2f58c1a0fa8d101ec17d434b98543dc82de84a748525ac8a740df024b12eeea8`; evidence `ev-ce04edcd4268b39ae624ee508cac9137878af714dd9c2a8aa91ae7af7252efae` — `src/Resources/config/services.xml`:123.
- [F152] Fact `fact-e7be041070f3b36dca5b216db1e812ddbbcbf30df5034c78ed66110275dbea93`; evidence `ev-4b87333730da158b0ce2dc58febf33d98026b8f93479262a438bdc5845371658` — `src/Resources/config/services.xml`:122–123.
- [F153] Fact `fact-1ae312743c4edb7c494dfd82d341c2d60949505749e1dbb4ca6e4ed74187548a`; evidence `ev-05835ff7459e77cbe2d6fded4157cad6d7934c734b183da2ec6de83a70d5715c` — `src/Resources/config/services.xml`:126–129.
- [F154] Fact `fact-f7e537a05fae08c0af78cbf4ad3c87d41299a61a39dad95efda3396c55430acc`; evidence `ev-4d19f5e45e2542cbac9335d1c34d2f858f08f82d7c97eef0fb0917a22967ea50` — `src/Resources/config/services.xml`:129.
- [F155] Fact `fact-5ff6e118ebc6c41db3c10a7c4de63812854c244396640d09088f5a51a8fe506d`; evidence `ev-f1877ffe2c3515ec01e3d2a14a1e1e67f405aa687b5ce13e8a2f016f99e1f63e` — `src/Resources/config/services.xml`:133.
- [F156] Fact `fact-9936d61e3d99c4e7fd0320cf710f6933977193eb8ae727f0094eb4f956ab385e`; evidence `ev-9c4733f7fa1520fe77b48ba43de8104bead2d24f349cf9bed73386ad9b46a025` — `src/Resources/config/services.xml`:132–133.
- [F157] Fact `fact-7ca34e796da61fcf06d6158be0e285cde7fea4e30f27f86d893c4d5046812df6`; evidence `ev-5df025a096898bff29ec044bdce05660a125262bd8287a382f491b3d4468795a` — `src/Resources/config/services.xml`:195–199.
- [F158] Fact `fact-e72aeaf768179203dee26344d6123beb58ba452a8ae9cd7e8055f0ee4fa8ab96`; evidence `ev-a367c3238f77fa8568676095c4f059893a96432842eba863e47fc0bfded1453e` — `src/Resources/config/services.xml`:103–106.
- [F159] Fact `fact-aa3e59c9b813d386cc34128989290f1ddafdf8560d823afe4e0364a5ad0b0fae`; evidence `ev-826650761caa5288a84f2880641a9d8b54283b9a77eea1f7203ee0e7b17af1bc` — `src/Resources/config/services.xml`:40–41.
- [F160] Fact `fact-dd0d86cd908460ad35d757506d1e016e272876281b77f75a7f75ef91c33804b1`; evidence `ev-c50a65de1999c4c0c265d032fda89f1982f77e36a458b70384532557f3b9bfc8` — `src/Resources/config/services.xml`:41.
- [F161] Fact `fact-60934910b68040361c57a46150c6aed9f0fe0905b892199d209ef1df846ddd5a`; evidence `ev-0d3f7fb3fa967791012c4a8e05ddbee7ecc808e1e24f2906486feb54f8ab6e13` — `src/Resources/config/services.xml`:45.
- [F162] Fact `fact-c4a5afa652f9aedf02db2cc98beed120c6673112b485d159acffef73e268de52`; evidence `ev-d9545e520ab4fa00c7a1fa8fb189cb0d363dee95ce3245ad60bf3390755ead9e` — `src/Resources/config/services.xml`:44–45.
- [F163] Fact `fact-0b3e0c55c3f8e667a27bb0fb8e390b53878d7a020612dc55059884433876d80c`; evidence `ev-c8c0595de16dbc62249a2e40cb45c3a449edebc47d90715597eb5a1e11dbb78a` — `src/Resources/config/services.xml`:48–49.
- [F164] Fact `fact-ec0f2eff19750cd3cadc910c2e873b444d17bd3c4c9bb885a677ecd4485d0a5a`; evidence `ev-e1c67ab6d4a2086394e82595a4027b8f90ede793097d3a898daab6fa35ba578f` — `src/Resources/config/services.xml`:49.
- [F165] Fact `fact-3dc0e2d1ae09f56259bf23123f084cf428e962c3b0679125a8af26d3e88fc127`; evidence `ev-7d7cdc9e807de661e96a4941fe5d0e285b490baa0217d1f22579ad3c298a7b3a` — `src/Resources/config/services.xml`:52–53.
- [F166] Fact `fact-f45a0ac68358e42899bbc8cfcd43d1606206930d1821dc2d40d960249dd62206`; evidence `ev-2d7d5c200537a324b6146abc688d7523d7ff94c3c9b4bc3d7bf4fd37e7f7c77d` — `src/Resources/config/services.xml`:53.
- [F167] Fact `fact-357aefaa8d759d15f3c60321c5294c563699087c862f66a093eed3a98752b3d0`; evidence `ev-22a6be049ce8dddeac627d7f4cd79107a3b129d60068036e8ed134a3e34c497b` — `src/Resources/config/services.xml`:57.
- [F168] Fact `fact-9ad7f1465d5d243559cfaecfde4b8329bd8d8b3b3a1aaa3da65ac8636a9e3449`; evidence `ev-57d6d78123a8323c4a6db353c80573655ae77a84d58f000d0bccf7ea280da27d` — `src/Resources/config/services.xml`:56–57.
- [F169] Fact `fact-a267ac53de18689c96e28fd4ff7309cb5ac372e721391b32b983371ac3a3079a`; evidence `ev-0fdff18c2a4c52a48a77b0037be27f351fc10f0d3d5787e325521692623493ac` — `src/Resources/config/services.xml`:70–74.
- [F170] Fact `fact-552f2ab034f7dd3b91f25a58ab6b32b4a21af2d67ce120964b54b718fc51173c`; evidence `ev-619fb6b7469097d9c71bee72eee376323421c9be4d27c145b3ed63d055093fe7` — `src/Resources/config/services.xml`:88–93.
- [F171] Fact `fact-aec385cebca748c94fddc9e20c7dff7d0ac2aa7f1102adc95f81e0610371b76b`; evidence `ev-33f9634ef575806b9f4729ebe1e82225f335c504ee4a669e240d20db09ab9219` — `src/Resources/config/services.xml`:79–83.
- [F172] Fact `fact-3776edcc5f4b681e5a240e0f415fa4741b7285e525216968cb48c6fb9e38696a`; evidence `ev-c661eaee5e533c0d2a6d6e4949d5b9b3aac44a61b40dcef0c2cefc8c53f90df6` — `src/Resources/config/services.xml`:98–99.
- [F173] Fact `fact-5ae0e08a33d550840aa6ca60b37f9d961adcfb3feab0e8dd651267b1c98f19f6`; evidence `ev-5cdae9b4db57031df0d46a240d379c178719d2661634a66d81e8e7049682a758` — `src/Resources/config/services.xml`:180–185.
- [F174] Fact `fact-892d89ff385620ca27fab7ff9b494d2be7b8834ab156627c2e0ccb9a8b02c0ba`; evidence `ev-e5eeee11a0d4cdfe70baa76e2cf008c215c9cdd7c622486143aaade3e0b3d5a3` — `src/Resources/config/services.xml`:185.
- [F175] Fact `fact-649a7d6a3381b5751ab63a62dfe82458bb30bce4a0b662caf4516a4417c47a22`; evidence `ev-9192c0a68d2a7e465cc9a9e5c499a37af53101add5980e11f658852fbcaac989` — `src/Resources/config/services.xml`:60–66.
- [F176] Fact `fact-549fb65c837da4dba6935a7d39244d879cffb5393e96efcf1a1d8cb33885905c`; evidence `ev-f6474c17b26f48d6a1c14f939bc0484aac892d6034f05f9fe64a78a70a6d1334` — `src/Resources/config/services.xml`:175–177.
- [F177] Fact `fact-f99e2efb4d2fd288eac8fa6959afd2774bdf5423692cd06ae9732b20350761ac`; evidence `ev-e68fb7b716d7b83ad2799b07a17274a0354c786458b0d28688e9af41235523bb` — `src/Resources/config/services.xml`:188–192.
- [F178] Fact `fact-7b78b5f404948b50aeefdaee803fc99aaf6a93d16d6c678e134b18266072a58a`; evidence `ev-e4665df00f7c7be05f3022dc792d5450075138d98bcdf040ee4a36d294f9da48` — `src/Resources/config/services.xml`:202–210.
- [F179] Fact `fact-609ce53c168db3ec164dec405bb1be9d040c1525d261a63017b67db3a60621b8`; evidence `ev-7be2f4713fe497cac3183f7b373cc2c243001663c180e110101164b642d57e66` — `src/Resources/config/config.xml`:77–82.
- [F180] Fact `fact-6199830d91dcd8cd1db92a6eb774c1dc017c75ef485e7baa32663f691c96a1bc`; evidence `ev-b1f1613eb61d16c184e65fdddebe75183fa38c809f4b057d8dc1de4be92b426a` — `src/Resources/config/config.xml`:68–73.
- [F181] Fact `fact-70c60f1cd747645499cd50aca1fd2c77492ebf3f976c758fca99414205d71f34`; evidence `ev-3f56f229197eb41d3ccabbb04d5c5e9b73141394b76f47e2e0513003966bd955` — `src/Resources/config/config.xml`:86–89.
- [F182] Fact `fact-e413ea1f47ffa09ea3a29143a1a2fde5e90eab4ee3ff099b3b222bbc4786e209`; evidence `ev-3cad6a5902cf55942eeda9c5c6a82945e0b6068fc85e2f675c55f5e1580e1ad6` — `src/Resources/config/config.xml`:98–101.
- [F183] Fact `fact-ee4ba08a87d8342a4d6d60331014895d3a98c3756f80306793f31e7f09868882`; evidence `ev-b464cd96012f5bac5f578b014aaaae548c3674049b745e2aa81350f167fb64c8` — `src/Resources/config/config.xml`:9–12.
- [F184] Fact `fact-d270c3c5f23e5f7e8f67ce278d2e4ba97cf42545ef2e201bd7513e99fb8b6eaa`; evidence `ev-5117786ff99e21463fb2624574d40558a00107e8533a78766648583304e7c14f` — `src/Resources/config/config.xml`:35–38.
- [F185] Fact `fact-1826b14260c49a8761aa5fa59915cddeccd41bdcf56eae37cbc49749e7455481`; evidence `ev-b336eb35da1b41ca9d451be18ec9d58cdd70de3818f00ea80edae0d3c04b5fdd` — `src/Resources/config/config.xml`:28–31.
- [F186] Fact `fact-7ced99b05e1f2324730c56abdbafabf3fab47844456b8a2c86cc509ed3447063`; evidence `ev-835e2e1058a88b729679502bfdf8079bbca71cf8c9b9a9aef3caf22281486a72` — `src/Resources/config/config.xml`:47–50.
- [F187] Fact `fact-53a10276676050874dd6886ce77a34c5590dfe0252bc79db6175c9b8395fdf9d`; evidence `ev-bfba2674f863430791660cdaf6dc6b99b47efd410d0dafc87f8255ca79f7e38a` — `src/Resources/config/config.xml`:54–57.
- [F188] Fact `fact-bdb81de5b298bfd08092296f0917ed82d41b79c81f6ddbd4624a6f15a226c93c`; evidence `ev-1fa58802fd5d80486787b611a3c9404d9ff84b4271e0bb04aeb31046bb19e36c` — `src/Resources/config/config.xml`:61–64.

## Analysis limitations

- Extension code is not executed and runtime behavior is not verified.
- Effective container configuration and database state are not resolved or checked.
- Declared compatibility does not guarantee compatibility.
- Dynamic and unsupported declarations remain unresolved.
- The report does not reconstruct complete business logic.
- Markdown rendering is not a general-purpose secret scanner.

