<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Support;

use ExtensionLens\Ai\AiObservation;
use ExtensionLens\Ai\AiProviderException;
use ExtensionLens\Ai\AiProviderInterface;
use ExtensionLens\Ai\AiRequest;
use ExtensionLens\Ai\AiResponse;
use ExtensionLens\Ai\AiUnknown;

final readonly class MockedAiProvider implements AiProviderInterface
{
    public function __construct(private bool $fail = false)
    {
    }

    public function name(): string
    {
        return 'mocked';
    }

    public function interpret(AiRequest $request): AiResponse
    {
        if ($this->fail) {
            throw new AiProviderException('MOCKED_FAILURE');
        }
        $factIds = array_slice($request->context->factIds, 0, 2);
        $evidenceIds = array_slice($request->context->evidenceIds, 0, 1);
        $observations = [];
        if ($factIds !== [] || $evidenceIds !== []) {
            $title = 'Mocked synthetic purpose';
            $description = 'Mock interpretation: the synthetic extension declares several integration entry points; this describes fixture declarations only.';
            $seed = implode("\0", ['PURPOSE', $title, $description, ...$factIds, ...$evidenceIds]);
            $observations[] = new AiObservation('ai-' . substr(hash('sha256', $seed), 0, 40), 'PURPOSE', $title, $description, $factIds, $evidenceIds, ['Mocked provider output; not a verified business outcome.']);
        }
        $unknowns = [new AiUnknown('unknown-' . substr(hash('sha256', 'runtime-execution-unknown'), 0, 40), 'Which declared handlers execute for a given installation?', 'The fixture and static records do not establish runtime dispatch.', $factIds, $evidenceIds)];
        return new AiResponse($observations, $unknowns);
    }
}
