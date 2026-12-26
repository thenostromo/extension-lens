<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Data;

use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;

final class RecordExtension extends EntityExtension
{
    public function getDefinitionClass(): string
    {
        return RecordDefinition::class;
    }
}
