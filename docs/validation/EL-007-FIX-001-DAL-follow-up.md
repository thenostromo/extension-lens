# EL-007-FIX-001 DAL Follow-up Validation

This document records a focused follow-up to the EL-007 real-world validation. The original EL-007 report remains historical evidence and its overall verdict remains **PARTIAL**. Correcting a product defect does not retroactively change that verdict or establish runtime correctness.

## Scope and reproducibility

The follow-up reuses the same immutable source snapshots and the same declared production source scope from [EL-007](EL-007-real-world-validation.md): root `composer.json`, root license file, scanner-supported files under `src/`, and root `Resources/`. Targets were not installed, executed, or modified. No target dependencies or scripts were run, and no provider request was made.

| Target | Immutable revision | Existing scoped fingerprint | Indexed files / bytes |
|---|---|---|---:|
| OpenBlogware 5.5.0 | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | `c7326398beb46f8d024495e231b7a8e612ea30eaad56cf0b2c4253906d321830` | 276 / 573,696 |
| FroshPlatformTemplateMail 4.0.0 | `6158850a6f22b779fd562b5dc9f595434cd40990` | `fbdfda0b562bd700092cb2cfbec69cac6993523a63e4bae2db7ed2431ca845b9` | 32 / 54,875 |

The fingerprints and scope are unchanged from the earlier validation. Commands below use the original local snapshots; replace the absolute target with the matching checkout path:

```bash
./bin/extension-lens analyze "$TARGET"
./bin/extension-lens analyze "$TARGET" --semantic=static
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static
./bin/extension-lens analyze "$TARGET" --semantic=static --format=markdown
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static --format=markdown
```

The six machine-readable outputs (v4, v5, and v7 for both targets) validated against their accepted schemas. Each invocation was repeated and the corresponding output was byte-identical. v5 and v7 Markdown outputs were also repeated byte-for-byte. The report files used for this comparison were kept outside the repository in `/tmp/extension-lens-el007-fix001/`.

Snapshot size and indexed size are different measures. Frosh's declared scope contains 32 files / 54,875 bytes; the scanner indexes 31 files / 53,799 bytes after configured exclusions. OpenBlogware's scope has 277 files / 574,804 bytes; the scanner indexes 276 files / 573,696 bytes. The one-file and byte differences must not be read as analysis failure or as identical scope and scanner counts.

| Target | CLI status | Indexed files / bytes | Facts / evidence | DAL records / field records | v4 | v5 | v7 | v7 QA scenarios |
|---|---|---:|---:|---:|---|---|---|---:|
| OpenBlogware | PARTIAL | 276 / 573,696 | 2,424 / 2,424 | 21 / 32 | valid | valid | valid | 100 generated, 98 omitted |
| FroshPlatformTemplateMail | PARTIAL | 31 / 53,799 | 479 / 479 | 6 / 1 | valid | valid | valid | 35 generated, 0 omitted |

OpenBlogware's v7 QA candidate count is now 198, with 100 generated and 98 omitted. The earlier report had 214 candidates and 114 omissions. The difference follows from corrected DAL declarations no longer presenting malformed association fields as unsupported field records; QA output remains bounded and partial.

## Constructor signatures checked

Constructor parameter names and positions were checked in Shopware's immutable 6.6.10.0 and 6.7.0.0 source revisions:

- [Shopware 6.6.10.0, `8e82eccf0fdb845bb2ef7f59be85bfb1e975f4e0`](https://github.com/shopware/shopware/tree/8e82eccf0fdb845bb2ef7f59be85bfb1e975f4e0/src/Core/Framework/DataAbstractionLayer/Field)
- [Shopware 6.7.0.0, `aabbca9f57a4ecb38653b302704e69bcbdc6035c`](https://github.com/shopware/shopware/tree/aabbca9f57a4ecb38653b302704e69bcbdc6035c/src/Core/Framework/DataAbstractionLayer/Field)

Both revisions use the following supported mappings:

| Field constructor | Property name | Separate local storage name |
|---|---|---|
| `IdField`, `StringField`, `IntField`, `FloatField`, `BoolField`, `DateField`, `DateTimeField`, `JsonField`, `FkField` | `propertyName` at position 1 | `storageName` at position 0 |
| `ManyToOneAssociationField` | `propertyName` at position 0 | `storageName` at position 1 |
| `OneToManyAssociationField` | `propertyName` at position 0 | Not established by this constructor |
| `ManyToManyAssociationField` | `propertyName` at position 0 | Not established by this constructor |

Supported named arguments are resolved by parameter name. A missing, dynamic, duplicate, unpacked, or ambiguous required property argument is not converted into a field record. Where the property is known but a constructor that defines a separate storage name has an unknown storage argument, the field is retained with `storage_name: null` and an unresolved record. Association reference classes, mapping definitions, mapping columns, reference fields, and local fields are not treated as local storage names.

## Before and after findings

| Check | Before EL-007-FIX-001 | After EL-007-FIX-001 |
|---|---|---|
| OpenBlogware association properties | 13 fields had `property_name: null`; v4, v5, and v7 failed schema validation. | 0 null property names among 32 represented fields; all v4/v5/v7 reports validate. |
| Many-to-one argument order | The common position assumption could reverse property and storage values. | `blogAuthor` → `author_id`, `cmsPage` → `cms_page_id`, and `salutation` → `salutation_id` are represented in the correct slots. |
| One-to-many | Reference class/field positions could be mistaken for storage. | Properties such as `blogEntries`, `navigationSalesChannels`, and `blogTranslations` are represented; storage is null. |
| Many-to-many | Mapping references and columns could be mistaken for property or storage. | `blogCategories`, `tags`, and `blogEntries` properties are represented; storage is null. |
| Entity names | Literal `self::ENTITY_NAME` was unresolved. | Three directly declared local literal constants resolve to `werkl_blog_author`, `werkl_blog_category`, and `werkl_blog_entry`. |
| External entity constants | External constants were unresolved. | `TagDefinition::ENTITY_NAME` remains unresolved; no external dependency is loaded and no relationship is inferred from that constant. |
| Frosh DAL | One `StringField` declaration was valid. | The same `frosh_template_mail` / `froshTemplateMail` declaration remains correct and schema-valid. |

Representative source anchors in OpenBlogware 5.5.0:

- `src/Content/Blog/BlogEntryDefinition.php:35-40` declares and returns local `ENTITY_NAME`.
- `src/Content/Blog/BlogEntryDefinition.php:84-87` declares many-to-many and many-to-one fields. In particular, `ManyToOneAssociationField('blogAuthor', 'author_id', ...)` maps to property `blogAuthor` and storage `author_id`.
- `src/Content/Blog/Aggregate/BlogEntryBlogCategoryMappingDefinition.php:18-22` declares and returns another local entity constant.
- `src/Content/Extension/TagExtension.php:23-26` returns `TagDefinition::ENTITY_NAME`; this remains unresolved because the constant is external to the indexed target source.

The scan retained 2,424 facts and 2,424 evidence records for OpenBlogware, and 479 facts and 479 evidence records for Frosh. DAL field records are checked against their supporting field facts before report serialization. Dynamic or unsupported property declarations remain unresolved and contribute to partial analysis instead of generating schema-invalid fields.

## Performance and coverage

Measurements were taken in Linux with PHP 8.4.25 using `/usr/bin/time`; elapsed wall time and maximum resident set size are host measurements, not PHP heap measurements. A v4 run took approximately 0.27 seconds and 52,816 KiB for OpenBlogware, and 0.08 seconds and 41,400 KiB for FroshPlatformTemplateMail. Both CLI invocations exited 0. The v4/v5/v7 reports remain `PARTIAL`; this represents the supported static subset and unresolved or incomplete declarations, not failed runtime behavior.

No exhaustive manual re-review of every third-party fact was performed. The follow-up specifically compared the affected DAL constructor families, local entity constants, report validation, counts, and deterministic output against the source anchors above. Other EL-007 category-stratified review results remain as originally documented.

## Contract documentation discrepancy and remaining limitations

The frozen v4 contract prose currently describes both DAL field names as nullable, while the frozen v4 JSON Schema requires `property_name` to be a string and permits `storage_name` to be nullable. The implementation now follows the schema and omits an unrepresentable field when its required property name is unknown. This discrepancy is recorded here rather than changing frozen contract prose or schema files.

The frozen v5 schema also contains a malformed `required` keyword placement in its conditional branch for a `COMPLETE` semantic report. These real-world v5 reports are `PARTIAL` and validate. The malformed branch was not changed because accepted schemas are immutable. A future focused contract maintenance decision is required to address it without silently changing an accepted schema.

This evaluation does not establish a complete DAL schema, effective runtime registration, database state, Shopware compatibility, or runtime correctness. External constants, dynamic arguments, and unsupported expressions remain unresolved.
