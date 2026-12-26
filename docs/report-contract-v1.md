# JSON Report Contract v1

The initial contract is identified by `schema_version: "1.0.0"`. This version is independent of the package version. The machine-readable JSON Schema is in `docs/schemas/report-v1.schema.json`.

```json
{
  "schema_version": "1.0.0",
  "product": "ExtensionLens",
  "target": "path/to/extension",
  "analysis": {
    "status": "NOT_ANALYZED",
    "message": "Source analysis is not implemented in this version."
  },
  "evidence": []
}
```

`target` is the input string supplied to the CLI and is preserved as JSON data, including characters that Symfony Console normally treats as markup. `analysis.status` is `NOT_ANALYZED` for this foundation release. The report implementation always sets `evidence` to an empty array, and the schema rejects non-empty evidence for this status. Consumers must not infer that an empty evidence array means a successful scan.

## Versioning and validation

The schema is Draft 2020-12 and is validated in PHPUnit and CI. A schema version identifies one immutable contract: the schema for `1.0.0` accepts only `schema_version: "1.0.0"` and rejects unknown properties and versions. Do not edit the meaning or accepted payload of a published schema version in place.

Create a new schema file and exact version for every contract revision. A minor revision may add optional fields while keeping all existing meanings and requirements; a major revision is required for changed meanings, removed or newly required fields, or other incompatible payload changes. A patch revision may only correct documentation or schema defects without changing which reports are accepted. Consumers must select the schema matching the exact `schema_version`; unknown versions are unsupported.

Version `1.0.0` describes only the current `NOT_ANALYZED` report. It does not define fields for completed analysis, evidence records, or AI output.
