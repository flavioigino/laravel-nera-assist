<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Services\Learning\DecisionEvidence;
use App\Services\Learning\LearningEngine;
class LearningFoundationTest extends TestCase {
 use RefreshDatabase;
 public function test_evidence_preserves_context_and_only_candidate_ids_and_scores(): void {
  $e=(new DecisionEvidence)->capture(['candidates'=>[['id'=>1,'score'=>.9,'title'=>'private'],['id'=>2,'score'=>.7]],'truncated'=>false],3,4,'1');
  $this->assertSame('1',$e['learning_version']);$this->assertSame(3,$e['learning_product_id']);$this->assertEqualsWithDelta(.2,$e['learning_margin'],.00001);$this->assertStringNotContainsString('private',$e['learning_candidates']);
 }
 public function test_dry_run_does_not_write_and_run_persists_summary(): void {
  $engine=app(LearningEngine::class);$this->assertSame(0,$engine->analyze(30,500)['total']);$this->assertDatabaseCount('learning_runs',0);$engine->analyze(30,500,true);$this->assertDatabaseCount('learning_runs',1);
 }
}
