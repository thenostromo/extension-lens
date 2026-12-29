# EL-014: Post-release documentation and developer experience

## Release record

- Product release: ExtensionLens v0.2.0.
- Annotated tag: v0.2.0, targeting commit eeaad647c7b04b84baec4d6a7a4b79e08c46d426.
- [GitHub Release](https://github.com/thenostromo/extension-lens/releases/tag/v0.2.0) is public.
- [Packagist package](https://packagist.org/packages/thenostromo/extension-lens) is published.
- The owner confirmed successful installation through Packagist.
- Release CI [run 200](https://github.com/thenostromo/extension-lens/actions/runs/52454898657) passed on PHP 8.4 and 8.5, including tests, analysis, style, schema validation, CLI smoke tests, installed-binary checks, and production archive checks.

The immutable v0.2.0 tag and release were not modified during this documentation task. No new release or package version was created.

## Installation verification boundary

The owner-reported Packagist installation is recorded as confirmed by the owner. An independent clean install could not be completed in this environment: repo.packagist.org did not resolve from the container DNS resolver. That attempt is not marked as a pass.

Global Composer installation was not added to the README because it could not be independently tested here. The documented project-level Composer install exposes the CLI under vendor/bin/extension-lens.

## Repository discoverability

The public GitHub repository currently has:

- A description matching the README product positioning.
- Topics: shopware, static-analysis, php, cli, extension-analysis, and quality-assurance.
- MIT license metadata and Issues enabled.
- No repository Website URL set.
- Public visibility and a visible v0.2.0 Release.

No repository settings were changed. The owner may consider setting the repository Website field to the Packagist package page or the README, but this is optional.

## Documentation checks

The README badge markup uses the standard Packagist, GitHub Actions, PHP requirement, and MIT badge endpoints, with each badge linked to its package, workflow, or license page. The markup and destinations were reviewed, but image rendering could not be independently observed because this environment could not fetch external badge images.

The updated README links to Packagist, the published Release, the active report contracts, existing synthetic reports, and the pinned real-world summary examples. The real-world comparison reuses the measured line counts from the [EL-012 validation](EL-012-functional-summary-validation.md). Those analyses were partial static reviews, not runtime verification.

The CLI demonstration uses only the synthetic integration fixture. It includes actual output lines, F/Q evidence references, and the report's PARTIAL coverage statuses. No target code, target dependencies, private source, or real AI response was used.
