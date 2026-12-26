# Repository Guidance

- Read `README.md` and the relevant architecture docs before changing boundaries or report structure.
- The core under `src/` must not depend on Shopware packages.
- Never execute target extension code or load remote resources.
- Scanner paths must remain under the canonical root; skip symlinks and non-regular files before reading.
- Reject stream wrappers before any filesystem call. A root symlink is canonicalized and accepted; all nested symlinks are skipped.
- Keep directory enumeration, file reads, facts, and unresolved references within configured limits. Do not claim atomic filesystem isolation; identity checks only detect some concurrent changes.
- Keep `docs/report-contract-v1.md` and `report-v1.schema.json` unchanged. Report changes belong in a new versioned contract and schema.
- Use one scanner-read byte snapshot for file hashing and PHP parsing. Do not retain source bytes in report output.
- Treat NameResolver errors as incomplete PHP analysis. Preserve original and resolved names when static resolution is unique; represent ambiguous names explicitly. First-class callables are references, not invoked calls.
- Every extracted fact must be `DIRECT_CODE_FACT` and link to validated relative-path evidence with a matching digest and line range.
- Validate unresolved references and all status/coverage relationships before report output. Invalid UTF-8 paths must never be replaced with colliding evidence paths.
- Preserve the CLI exit code contract: `0` success, `2` invalid input, `3` analysis not performed/failed, and `4` reserved for requested AI provider failures.
- Keep `NOT_ANALYZED` reports free of evidence and validate every report schema revision with JSON Schema Draft 2020-12.
- Add tests for functional changes and run all three Composer checks.
- Run `composer validate --strict`, `composer audit --locked`, `composer validate-schema`, and both CLI binary smoke scripts.
- Use English for project documentation and Conventional Commits for commit messages.
- Do not add AI source transmission without explicit user consent in the product design.
