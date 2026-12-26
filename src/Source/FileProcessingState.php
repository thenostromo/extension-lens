<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

enum FileProcessingState: string
{
    case Indexed = 'INDEXED';
    case Parsed = 'PARSED';
    case ParseError = 'PARSE_ERROR';
}
