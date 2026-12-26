# Repository Guidance

- Read `README.md` and the relevant architecture docs before changing boundaries or report structure.
- The core under `src/` must not depend on Shopware packages.
- Never execute target extension code. EL-002 does not read target files.
- Keep report changes compatible with `docs/report-contract-v1.md`; version breaking changes explicitly.
- Preserve the CLI exit code contract: `0` success, `2` invalid input, `3` analysis not performed/failed, and `4` reserved for requested AI provider failures.
- Keep `NOT_ANALYZED` reports free of evidence and validate every report schema revision with JSON Schema Draft 2020-12.
- Add tests for functional changes and run all three Composer checks.
- Run `composer validate --strict`, `composer audit --locked`, `composer validate-schema`, and both CLI binary smoke scripts.
- Use English for project documentation and Conventional Commits for commit messages.
- Do not add AI source transmission without explicit user consent in the product design.
