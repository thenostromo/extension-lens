<?php

declare(strict_types=1);

use ExtensionLens\Application\ApplicationFactory;
use ExtensionLens\Tests\Support\MockedAiProviderFactory;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

require dirname(__DIR__) . '/vendor/autoload.php';

$previousKey = getenv('OPENAI_API_KEY');
putenv('OPENAI_API_KEY=fixture-key');
try {
    $application = (new ApplicationFactory(new MockedAiProviderFactory()))->create();
    $input = new ArrayInput([
        'command' => 'analyze', 'target' => 'fixtures/shopware/SyntheticIntegration',
        '--semantic' => 'ai', '--ai-provider' => 'openai', '--ai-model' => 'fixture-mock-v1',
        '--ai-context' => 'facts-only', '--allow-ai-transmission' => true,
        '--qa' => 'static', '--format' => 'markdown',
    ]);
    $output = new BufferedOutput();
    $exitCode = $application->run($input, $output);
    if ($exitCode !== 0) {
        fwrite(STDERR, "Mocked v7 QA Markdown generation failed.\n");
        exit($exitCode);
    }
    fwrite(STDOUT, "<!-- Mocked fake-provider output; no real AI request. -->\n\n" . $output->fetch());
} finally {
    if (is_string($previousKey)) { putenv('OPENAI_API_KEY=' . $previousKey); } else { putenv('OPENAI_API_KEY'); }
}
