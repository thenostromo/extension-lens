<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1700000000 extends MigrationStep
{
    public function __construct(protected Connection $connection)
    {
    }

    public function getCreationTimestamp(): int
    {
        return 1700000000;
    }

    public function update(): void
    {
        $this->connection->executeStatement('CREATE TABLE fixture_synthetic (id INT)');
    }

    public function updateDestructive(): void
    {
    }
}
