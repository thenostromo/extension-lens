<?php

declare(strict_types=1);

use ExtensionLens\Application\ApplicationFactory;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

require dirname(__DIR__) . '/vendor/autoload.php';
$application = (new ApplicationFactory())->create();
$input = new ArrayInput([
    'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
    '--qa' => 'static', '--format' => 'markdown',
]);
$output = new BufferedOutput();
$exitCode = $application->run($input, $output);
if ($exitCode !== 0) { fwrite(STDERR, "Static QA Markdown generation failed.\n"); exit($exitCode); }
fwrite(STDOUT, $output->fetch());
