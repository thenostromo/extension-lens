<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration\Subscriber;

use Shopware\Core\System\SystemConfig\SystemConfigService;

final class ConfigurationReader
{
    public function __construct(private SystemConfigService $configuration)
    {
    }

    public function configuredValue(): mixed
    {
        return $this->configuration->get('FixtureSyntheticIntegration.config.enabled');
    }
}
