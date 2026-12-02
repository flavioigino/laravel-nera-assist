<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\Learning\SuggestionGenerator;
class LearningSuggestionSimilarityTest extends TestCase {
 public function test_similarity(): void {$this->assertSame(1.0,(float)SuggestionGenerator::similarity(['a','b'],['b','a']));$this->assertSame(0.0,(float)SuggestionGenerator::similarity(['a'],['b']));$this->assertEqualsWithDelta(2/3,SuggestionGenerator::similarity(['a','b','c'],['a','b','d']),0.0001);}
}
