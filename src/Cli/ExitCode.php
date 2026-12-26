<?php

declare(strict_types=1);

namespace ExtensionLens\Cli;

enum ExitCode: int
{
    case Success = 0;
    case InvalidInput = 2;
    case AnalysisFailed = 3;
    case AiProviderFailed = 4;
}
