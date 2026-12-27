# ADR 0010: Preserve static-analysis boundaries under ambiguous declarations

- Status: Proposed for EL-004B-FIX-001 review
- Date: 2026-12-27

## Context

The initial advanced analyzer could retain stale PHP configurator bindings, interpret some noncanonical helpers as Symfony service references, treat class-level route defaults as malformed routes, and overstate migrations or service registration when declarations were dynamic or ambiguous. Intermediate definitions and repeated nested records also needed a shared bound.

## Decision

Accept only a top-level returned ContainerConfigurator closure with one typed parameter. Invalidate tracked variables after unknown assignments or unsupported control flow. Resolve Symfony helper functions through their canonical fully qualified names, and treat first-class callable expressions as references rather than invocations.

Keep source service declarations distinct across XML, YAML, and PHP. Preserve unknown booleans as null and preserve duplicate declarations without choosing an override order. Only explicit, source-backed service tags or supported autoconfiguration settings can be registration evidence; unsupported factories, parents, resources, or ambiguous declarations cannot establish registration.

Use the common safe Shopware XML loader for routing. Keep class-level route declarations separately evidenced when they declare defaults without a path. For migrations, require a typed DBAL parameter or property, and classify only direct, supported calls outside nested closures. For DAL fields, require resolved Shopware Field classes and report storage and property names separately where present.

Share an intermediate-record budget across platform analyzers and validate cross-record fact references before serialization. The v3 serializer rejects advanced findings; report contract 4.0.0 remains under review.

## Consequences

Unsupported or dynamic declarations lower coverage and appear as unresolved records instead of being assigned invented values or treated as runtime facts. The analyzer continues to avoid extension execution, container construction, database access, remote resource loading, and effective override inference.

## References

- [Symfony service configuration](https://symfony.com/doc/7.4/reference/configuration/services.html)
- [Symfony routing](https://symfony.com/doc/7.4/routing.html)
- [Shopware migration coding guidelines](https://github.com/shopware/shopware/blob/trunk/coding-guidelines/core/database-migations.md)
- [Shopware entity definitions](https://developer.shopware.com/docs/v6.6/guides/plugins/plugins/framework/data-handling/add-custom-complex-data.html)
