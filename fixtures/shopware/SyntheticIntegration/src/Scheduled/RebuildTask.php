<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Scheduled;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

final class RebuildTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'fixture.synthetic.rebuild';
    }

    public static function getDefaultInterval(): int
    {
        return 600;
    }
}
