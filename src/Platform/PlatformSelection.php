<?php

declare(strict_types=1);

namespace ExtensionLens\Platform;

enum PlatformSelection: string
{
    case Auto = 'auto';
    case Shopware = 'shopware';
    case None = 'none';
}
