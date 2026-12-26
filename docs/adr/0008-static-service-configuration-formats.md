# ADR 0008: Static service configuration formats

## Status

Accepted for EL-004B review.

## Decision

Normalize XML, YAML, and PHP service declarations into the existing Shopware service record model while preserving source format, declaration origin, and evidence. YAML uses `symfony/yaml` 7.4 with object construction and aliases disabled. PHP configuration is interpreted only as a syntax tree for a returned `ContainerConfigurator` closure; no closure or fluent method is called. Imports, resource expansion, conditional declarations, factories with unknown results, and dynamic values remain unresolved.

Source declarations are not compiled into an effective container. ExtensionLens does not infer cross-file override order, runtime registration, or instantiation.

## Rationale

Symfony documents service declarations in XML, YAML, and PHP. A shared normalized record lets subscriber and future integration analysis refer to declarations consistently while retaining the distinction between source files and runtime container behavior.

## Consequences

YAML parsing follows the library grammar without a custom parser, but only a conservative subset is interpreted. PHP parsing shares scanner-owned snapshots and is bounded to one file at a time. Evidence is file-level for YAML declarations and line-based for PHP/XML where available.

## References

- [Symfony service configuration](https://symfony.com/doc/7.4/reference/configuration/services.html)
- [Symfony YAML component](https://symfony.com/doc/7.4/components/yaml.html)
