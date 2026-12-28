# Report schema errata

## Frozen v5.0.0 schema

`docs/schemas/report-v5.schema.json` has a known invalid conditional structure at `allOf[5].then.properties.analysis.properties.required`. The `required` array is incorrectly nested inside the `properties` map, where an array is supplied where a property schema object is required; this is invalid JSON Schema rather than a valid ignored keyword. This means instance-only checks on PARTIAL reports do not establish that the intended COMPLETE semantic branch is valid.

Contract/schema 5.0.1 is the active corrected revision. It places `required: ["status"]` beside `properties` in the analysis object schema and preserves the intended condition. The historical 5.0.0 schema is not rewritten.

## Frozen v7.0.0 transitive dependency

The v7.0.0 schema document is frozen and structurally meta-schema-valid, but its `upstream_report.oneOf` references the defective v5.0.0 schema. Consequently, validation through v7.0.0 may encounter the v5.0.0 defect when validating semantic upstream reports. Contract/schema 7.0.1 references v4.0.0, v5.0.1, and v6.0.0 instead.

## Validation policy

Active schemas are meta-validated as Draft 2020-12 documents and their references are resolved from local schema files only. The historical v5.0.0 defect and v7.0.0 transitive dependency are reported separately. No statement that the affected frozen revisions are valid is implied by validation of patch revisions.
