# ADR 0009: Evidence-backed Shopware integration points

## Status

Accepted for EL-004B review.

## Decision

Represent routes, commands, scheduled tasks and handlers, migrations, DAL declarations, and plugin lifecycle overrides as separate source-backed records. Each record links to a fact and evidence. Service tags and PHP class declarations remain separate evidence. Report 4.0.0 describes only the supported static subset.

## Boundaries

The analyzer does not resolve effective runtime routes, container behavior, event/task dispatch, command execution, migrations already applied, database state, or complete DAL schemas. Route scope is reported only when declared. SQL is classified only when a literal query is called on an explicitly typed DBAL connection; query contents are never reported. Repository operations require a property typed as the recognized Shopware repository class.

## Rationale

Shopware and Symfony conventions describe declarations and runtime behavior separately. Preserving that distinction prevents static source evidence from being mistaken for proof of successful runtime integration.

## References

- [Symfony routing](https://symfony.com/doc/7.4/routing.html)
- [Symfony console commands](https://symfony.com/doc/7.4/console.html)
- [Shopware scheduled tasks](https://developer.shopware.com/docs/guides/plugins/plugins/plugin-fundamentals/add-scheduled-task.html)
- [Shopware plugin lifecycle](https://developer.shopware.com/docs/v6.5/guides/plugins/plugins/plugin-fundamentals/plugin-lifecycle.html)
- [Shopware entity definitions](https://developer.shopware.com/docs/v6.6/guides/plugins/plugins/framework/data-handling/add-custom-complex-data.html)
- [Shopware migration coding guidelines](https://github.com/shopware/shopware/blob/trunk/coding-guidelines/core/database-migations.md)
