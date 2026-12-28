<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Support;

use LogicException;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\ConsoleSectionOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;

/** Test output that captures stdout and stderr independently. */
final class SplitConsoleOutput extends StreamOutput implements ConsoleOutputInterface
{
    private OutputInterface $errorOutput;

    /** @param resource $stdout @param resource $stderr */
    public function __construct($stdout, $stderr)
    {
        parent::__construct($stdout, self::VERBOSITY_NORMAL, false);
        $this->errorOutput = new StreamOutput($stderr, self::VERBOSITY_NORMAL, false);
    }

    public function getErrorOutput(): OutputInterface
    {
        return $this->errorOutput;
    }

    public function setErrorOutput(OutputInterface $error): void
    {
        $this->errorOutput = $error;
    }

    public function section(): ConsoleSectionOutput
    {
        throw new LogicException('Console sections are not used in this test output.');
    }
}
