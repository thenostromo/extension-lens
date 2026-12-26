# Repository Guidance

- Read `README.md` and the relevant architecture docs before changing boundaries or report structure.
- The core under `src/` must not depend on Shopware packages.
- Never execute target extension code. EL-002 does not read target files.
- Keep report changes compatible with `docs/report-contract-v1.md`; version breaking changes explicitly.
- Add tests for functional changes and run all three Composer checks.
- Use English for project documentation and Conventional Commits for commit messages.
- Do not add AI source transmission without explicit user consent in the product design.
