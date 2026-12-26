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

`target` is the input string supplied to the CLI. `analysis.status` is `NOT_ANALYZED` for this foundation release. `evidence` is an empty array because no analysis is performed. Consumers must not infer that an empty evidence array means a successful scan.

Future additive fields may be introduced in a compatible contract revision. Changes to existing field meaning or required shape require a new major schema version. This document describes the current implementation rather than promising unimplemented fields.
