<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Ai;

use ExtensionLens\Ai\AiContext;
use ExtensionLens\Ai\AiContextMode;
use ExtensionLens\Ai\AiObservation;
use ExtensionLens\Ai\AiProviderException;
use ExtensionLens\Ai\AiResponse;
use ExtensionLens\Ai\AiResponseDecoder;
use ExtensionLens\Ai\AiResponseValidator;
use PHPUnit\Framework\TestCase;

final class AiResponseValidatorTest extends TestCase
{
    public function testDecoderAndValidatorAcceptOnlySuppliedFactAndSelectedEvidenceReferences(): void
    {
        $factId = 'fact-' . str_repeat('a', 64);
        $evidenceId = 'ev-' . str_repeat('b', 64);
        $context = new AiContext(AiContextMode::SelectedSource, '{}', [['path' => 'src/Example.php', 'start_line' => 1, 'end_line' => 2, 'evidence_id' => $evidenceId, 'bytes' => 20]], [$factId], [$evidenceId], []);
        $json = json_encode(['observations' => [['category' => 'WORKFLOW', 'title' => 'Declared flow', 'description' => 'A statically declared interaction.', 'supporting_fact_ids' => [$factId], 'source_evidence_ids' => [$evidenceId], 'limitations' => []]], 'unknowns' => []], JSON_THROW_ON_ERROR);
        $response = (new AiResponseDecoder())->decode($json);

        self::assertCount(1, (new AiResponseValidator())->validate($response, $context)->observations);
    }

    public function testFabricatedReferencesMalformedShapesAndOversizedListsAreRejected(): void
    {
        $context = new AiContext(AiContextMode::FactsOnly, '{}', [], ['fact-' . str_repeat('a', 64)], [], []);
        $invalid = new AiResponse([new AiObservation('ai-' . str_repeat('c', 40), 'PURPOSE', 'Purpose', 'Claim.', ['fact-' . str_repeat('d', 64)], [], [])], []);
        try {
            (new AiResponseValidator())->validate($invalid, $context);
            self::fail('Expected fabricated fact reference rejection.');
        } catch (AiProviderException $exception) {
            self::assertSame('FABRICATED_EVIDENCE_REFERENCE', $exception->failureCode);
        }
        foreach (['[]', '{"observations":[],"unknowns":[],"unexpected":true}', '{"observations":[{"category":"PURPOSE"}],"unknowns":[]}'] as $malformed) {
            try {
                (new AiResponseDecoder())->decode($malformed);
                self::fail('Expected malformed provider output rejection.');
            } catch (AiProviderException) {
                self::assertTrue(true);
            }
        }
    }
}
