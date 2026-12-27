<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Scheduled;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;

#[AsMessageHandler(handles: RebuildTask::class)]
final class RebuildTaskHandler extends ScheduledTaskHandler
{
    public function run(): void
    {
    }
}
