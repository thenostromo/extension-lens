# CLI demonstration: synthetic Shopware fixture

This excerpt was captured from an actual ExtensionLens 0.2.0 CLI run. The target is the repository's synthetic fixture; the excerpt is not a hand-authored analysis result.

~~~text
$ php bin/extension-lens analyze fixtures/shopware/SyntheticIntegration --semantic=static --qa=static --format=markdown --view=summary
- **Package:** `fixture/synthetic-integration`
- **Platform detection:** CONFIRMED
- **Declared dependencies:** `shopware/core: ^6.6 || ^6.7`
- A subscriber declaration maps `fixture.synthetic.event` to `onFixtureEvent` [F007] [F008] [F009].
- Supported declarations were reported for: HTTP routing (4); Event-driven integrations (1); Console commands (1); Scheduled processing (2); Services and decoration (9); Configuration (1); Migrations (1); Data abstraction layer (2); Plugin lifecycle (1).
- **Upstream analysis status:** PARTIAL
- **Overall QA report status:** PARTIAL
- **QA generation status:** PARTIAL
- **Generated / candidates / omitted:** 22 / 22 / 0
- **Plugin lifecycle (1 checks):** Lifecycle method: install [Q010] [F018].
~~~

The complete [reproducible Summary Markdown report](report-summary-synthetic.md) contains the generated Evidence appendix: each F alias maps to its original fact ID, evidence ID, relative path, and line range; each Q alias maps to its original QA scenario ID. The [JSON QA report](report-v7.0.1-qa-static.json) is also available. PARTIAL status is retained even though this fixture's QA scenario output omitted no candidates; upstream static analysis has an unresolved declaration. The findings do not establish effective service wiring or route behavior.
