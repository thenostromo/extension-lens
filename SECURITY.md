# Security Policy

## Supported versions

Security fixes are accepted for the `main` development branch. The first public release is being prepared; no published version is claimed here. Supported release versions will be listed after publication.

## Reporting a vulnerability

Use GitHub's private vulnerability reporting for `thenostromo/extension-lens` when it is available. If private reporting is unavailable, contact the repository owner privately through a verified channel. Do not publish exploit details or sensitive proof-of-concept material in a public issue before maintainers have had a chance to respond.

## Analysis boundaries

- ExtensionLens analyzes local source files and does not execute analyzed extension code, install target dependencies, instantiate a Shopware or Symfony runtime, or connect to a target database.
- The scanner applies canonical-root and symlink checks, but it does not provide an atomic filesystem snapshot or complete isolation from concurrent filesystem replacement.
- AI transmission is opt-in. A request requires the explicit authorization option and provider credentials from the local environment. Offline previews do not contact a provider.
- Sensitive-path filtering and credential redaction are heuristic. They cannot guarantee that all secrets or proprietary values are removed. Provider-generated text may quote sensitive content.
- AI interpretations may be incomplete or incorrect. A valid evidence reference does not prove that an interpretation is correct.
- Markdown escaping helps present untrusted text as literal content but is not a general-purpose secret scanner or a universal security guarantee for every Markdown renderer.
- Static findings and QA recommendations do not establish runtime behavior. QA recommendations require human review and must be carried out only in suitable isolated test environments.

See [the architecture and security boundaries](docs/architecture.md) and [AI report contract](docs/report-contract-v6.md) for implementation details.
