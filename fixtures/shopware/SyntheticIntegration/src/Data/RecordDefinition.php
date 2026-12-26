<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Data;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;

final class RecordDefinition extends EntityDefinition
{
    public function getEntityName(): string
    {
        return 'fixture_synthetic_record';
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([new StringField('label', 'label')]);
    }
}
