<?php

declare(strict_types=1);

namespace ExtensionLens\Tests\Semantic;

use ExtensionLens\Semantic\SemanticAnalysisResult;
use ExtensionLens\Semantic\SemanticIntegrityValidator;
use LogicException;
use PHPUnit\Framework\TestCase;

final class SemanticIntegrityValidatorTest extends TestCase
{
    public function testValidSemanticRecordsReferenceOnlyIncludedDirectFactsAndCoverageMatches(): void
    {
        $factId = 'fact-' . str_repeat('a', 64);
        $result = new SemanticAnalysisResult('COMPLETE', [$this->capability('cap-' . str_repeat('b', 40), [$factId])], [], [], false);

        (new SemanticIntegrityValidator())->validate($result, [$factId], 'COMPLETE');
        self::assertSame(1, $result->toArray()['coverage']['capabilities']);
        self::assertSame(0, $result->toArray()['coverage']['relationships']);
    }

    public function testRejectsMissingFactsEmptySupportAndDuplicateIdsAcrossRecordKinds(): void
    {
        $factId = 'fact-' . str_repeat('a', 64);
        $capability = $this->capability('cap-' . str_repeat('b', 40), [$factId]);
        $relationship = ['id' => $capability['id'], 'kind' => 'SERVICE_DECORATION', 'from' => 'a', 'to' => 'b', 'description' => 'declared', 'supporting_fact_ids' => [$factId], 'limitations' => []];
        $invalid = [
            [new SemanticAnalysisResult('COMPLETE', [$this->capability('cap-' . str_repeat('c', 40), ['fact-' . str_repeat('d', 64)])], [], [], false), [$factId], 'COMPLETE'],
            [new SemanticAnalysisResult('COMPLETE', [$this->capability('cap-' . str_repeat('e', 40), [])], [], [], false), [$factId], 'COMPLETE'],
            [new SemanticAnalysisResult('COMPLETE', [$capability], [$relationship], [], false), [$factId], 'COMPLETE'],
        ];
        foreach ($invalid as [$result, $facts, $status]) {
            try {
                (new SemanticIntegrityValidator())->validate($result, $facts, $status);
                self::fail('Expected semantic integrity validation to reject invalid records.');
            } catch (LogicException) {
                self::assertTrue(true);
            }
        }
    }

    public function testRejectsInvalidStatusCombinationsAndNotAnalyzedClaims(): void
    {
        $claim = $this->capability('cap-' . str_repeat('b', 40), ['fact-' . str_repeat('a', 64)]);
        $invalid = [
            [new SemanticAnalysisResult('COMPLETE', [], [], [], false), [], 'PARTIAL'],
            [new SemanticAnalysisResult('COMPLETE', [$claim], [], [], false), ['fact-' . str_repeat('a', 64)], 'NOT_ANALYZED'],
            [new SemanticAnalysisResult('NOT_ANALYZED', [$claim], [], [], false), ['fact-' . str_repeat('a', 64)], 'COMPLETE'],
            [new SemanticAnalysisResult('COMPLETE', [], [], [], true), [], 'COMPLETE'],
            [new SemanticAnalysisResult('UNKNOWN', [], [], [], false), [], 'COMPLETE'],
        ];
        foreach ($invalid as [$result, $facts, $status]) {
            try {
                (new SemanticIntegrityValidator())->validate($result, $facts, $status);
                self::fail('Expected semantic integrity validation to reject an invalid status.');
            } catch (LogicException) {
                self::assertTrue(true);
            }
        }
    }

    /** @param list<string> $facts @return array{id: string, category: string, title: string, description: string, related_components: list<string>, supporting_fact_ids: list<string>, limitations: list<string>} */
    private function capability(string $id, array $facts): array
    {
        return ['id' => $id, 'category' => 'HTTP_ENTRY_POINT', 'title' => 'Route', 'description' => 'Route declaration.', 'related_components' => [], 'supporting_fact_ids' => $facts, 'limitations' => []];
    }
}
