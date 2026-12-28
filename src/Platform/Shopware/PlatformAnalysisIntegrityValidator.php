<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

use LogicException;

/**
 * Protects normalized Shopware records from carrying malformed nested DAL fields or dangling facts.
 *
 * Frozen report schemas require a known non-empty DAL property name. Nullable storage names
 * represent fields that do not declare a separate local storage name or whose value is unresolved.
 */
final readonly class PlatformAnalysisIntegrityValidator
{
    /**
     * @throws LogicException If a DAL record or one of its fact links cannot be represented safely.
     */
    public function validate(PlatformAnalysisResult $result): void
    {
        $facts = [];
        foreach ($result->facts as $fact) {
            $facts[$fact->id] = $fact;
        }

        foreach ($result->dal as $record) {
            $kind = $record['kind'] ?? null;
            $factId = $record['fact_id'] ?? null;
            $expectedKind = match ($kind) {
                'ENTITY_DEFINITION' => 'DAL_ENTITY_DEFINITION',
                'ENTITY_EXTENSION' => 'DAL_ENTITY_EXTENSION',
                'REPOSITORY_OPERATION' => 'DAL_REPOSITORY_OPERATION',
                default => throw new LogicException('A Shopware DAL record has an unsupported kind.'),
            };
            if (!is_string($factId) || !isset($facts[$factId]) || $facts[$factId]->kind !== $expectedKind) {
                throw new LogicException('A Shopware DAL record must reference a matching existing fact.');
            }

            if ($kind === 'REPOSITORY_OPERATION') {
                continue;
            }
            if (!is_array($record['fields'] ?? null)) {
                throw new LogicException('A Shopware DAL declaration must contain a field list.');
            }

            foreach ($record['fields'] as $field) {
                if (!is_array($field)) {
                    throw new LogicException('A Shopware DAL field must be an object-shaped array.');
                }
                $propertyName = $field['property_name'] ?? null;
                $storageName = $field['storage_name'] ?? null;
                $fieldFactId = $field['fact_id'] ?? null;
                if (!is_string($propertyName) || trim($propertyName) === ''
                    || ($storageName !== null && (!is_string($storageName) || trim($storageName) === ''))
                    || !is_string($field['type'] ?? null)
                    || !is_string($fieldFactId)
                    || !isset($facts[$fieldFactId])
                    || $facts[$fieldFactId]->kind !== 'DAL_FIELD_DECLARATION') {
                    throw new LogicException('A Shopware DAL field must have a literal property name and a matching fact.');
                }

                $details = $facts[$fieldFactId]->details;
                if (($details['entity_class'] ?? null) !== ($record['class'] ?? null)
                    || ($details['field_type'] ?? null) !== $field['type']
                    || ($details['property_name'] ?? null) !== $propertyName
                    || ($details['storage_name'] ?? null) !== $storageName) {
                    throw new LogicException('A Shopware DAL field record must agree with its supporting fact.');
                }
            }
        }
    }
}
