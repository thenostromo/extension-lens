<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration;

use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\InstallContext;

final class SyntheticIntegration extends Plugin
{
    public function install(InstallContext $context): void
    {
        $this->activate($context);
    }
}
