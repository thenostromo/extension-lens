<?php

declare(strict_types=1);

namespace Fixture\SyntheticIntegration;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'fixture:inspect', description: 'Inspect the synthetic fixture')]
final class CommandFixture extends Command
{
}
