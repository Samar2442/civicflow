<?php

namespace Tests\Unit;

use App\Enums\PriorityLevel;
use App\Models\RiskFactorConfiguration;
use App\Services\AuditLogger;
use App\Services\PerceptualHashService;
use App\Services\RiskScoringService;
use App\Services\TextSimilarityService;
use PHPUnit\Framework\TestCase;

class DuplicateAndRiskUnitTest extends TestCase
{
    public function test_text_similarity_distinguishes_similar_and_different_descriptions(): void
    {
        $service = new TextSimilarityService();

        $similar = $service->similarityScore(
            'Deep pothole on Main Street near school crossing',
            'Large deep pothole on Main Street close to school'
        );
        $different = $service->similarityScore(
            'Deep pothole on Main Street near school crossing',
            'Broken solar streetlight in Riverside Park'
        );

        $this->assertGreaterThan(50.0, $similar);
        $this->assertLessThan(20.0, $different);
    }

    public function test_perceptual_hash_handles_missing_files_and_hamming_similarity(): void
    {
        $hasher = new PerceptualHashService();

        $this->assertNull($hasher->computeDHashFromFile('/nonexistent/file.jpg', 'image/jpeg'));
        $this->assertSame(100.0, $hasher->similarityScore('abcdef0123456789', 'abcdef0123456789'));
        $this->assertSame(0, $hasher->hammingDistance('abcdef0123456789', 'abcdef0123456789'));
        $this->assertLessThan(50.0, $hasher->similarityScore('0000000000000000', 'ffffffffffffffff'));
    }

    public function test_risk_band_classification_matches_configurable_ranges(): void
    {
        $riskService = new RiskScoringService(new AuditLogger());
        $bands = RiskFactorConfiguration::DEFAULT_BANDS;

        $this->assertSame(PriorityLevel::LOW, $riskService->classifyScore(12.5, $bands));
        $this->assertSame(PriorityLevel::MODERATE, $riskService->classifyScore(28.0, $bands));
        $this->assertSame(PriorityLevel::HIGH, $riskService->classifyScore(48.0, $bands));
        $this->assertSame(PriorityLevel::VERY_HIGH, $riskService->classifyScore(68.0, $bands));
        $this->assertSame(PriorityLevel::CRITICAL, $riskService->classifyScore(86.0, $bands));
    }
}
