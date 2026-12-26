<?php

declare(strict_types=1);

namespace ExtensionLens\Report;

enum AnalysisStatus: string
{
    case Complete = 'COMPLETE';
    case Partial = 'PARTIAL';
    case NotAnalyzed = 'NOT_ANALYZED';
}
