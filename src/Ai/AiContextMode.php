<?php

declare(strict_types=1);

namespace ExtensionLens\Ai;

enum AiContextMode: string
{
    case FactsOnly = 'facts-only';
    case SelectedSource = 'selected-source';
}
