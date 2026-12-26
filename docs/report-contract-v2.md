# JSON Report Contract 2.0.0

Schema 2.0.0 is a new, incompatible structural contract. The 1.0.0 document and schema remain unchanged. The machine-readable Draft 2020-12 schema is `docs/schemas/report-v2.schema.json`; automated tests validate reports against both schemas.

## Stage and status

This implementation emits `analysis.stage: "SOURCE_INDEX"`.

- `COMPLETE`: the bounded scan and supported PHP AST extraction completed within the declared policy. It does not mean business behavior is fully understood.
- `PARTIAL`: useful files or facts were found, but limits, read errors, or malformed PHP constrained results.
- `NOT_ANALYZED`: no supported source file was indexed. The CLI returns exit code 3.

`COMPLETE` and `PARTIAL` reports with useful indexed results return exit code 0. Invalid targets and CLI input errors return 2. Exit code 4 remains reserved for a future explicitly requested AI provider failure.

## Required top-level fields

- `schema_version`, `product`, and `target` identify the contract and requested local directory.
- `analysis` contains `stage`, `status`, and a scoped status message.
- `coverage` contains deterministic counts for visited entries, indexed files and bytes, PHP parse states, exclusions, and limit issues.
- `source_index.files` lists relative path, type, byte size, SHA-256, line count, and processing state. `source_index.issues` records exclusions, read errors, and limits.
- `evidence` contains `{id, path, start_line, end_line, sha256}` for each extracted fact.
- `facts` contains only directly observed PHP structure and static names. Each fact uses `classification: "DIRECT_CODE_FACT"` and an `evidence_id`.
- `unresolved` records dynamic function or method names that cannot be determined statically.

Whole source files are never embedded in the report. Evidence paths are relative to the scanned root and are validated against the index and digest.

## Scanner policy

The scanner defaults to 10,000 visited filesystem entries, 1,000 indexed files, 1 MiB per file, 32 MiB total, and directory depth 32. Tests may lower these bounds. It skips hidden entries, `vendor`, `node_modules`, `.git`, cache directories, symbolic links, special files, and unsupported extensions. Supported files are PHP, XML, JSON, YAML, JavaScript, TypeScript, and Twig. Only PHP is parsed at this stage.

Contract versions are exact. A future incompatible field or meaning change requires a new major schema version. New schema versions use new files; schema 1.0.0 is not modified in place.
