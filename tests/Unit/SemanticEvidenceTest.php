<?php
namespace Tests\Unit;
use App\Services\Knowledge\SemanticEvidence;
use PHPUnit\Framework\TestCase;
class SemanticEvidenceTest extends TestCase {
 public function test_synonyms_and_negation(): void {
  $this->assertSame(1.0,SemanticEvidence::score(['adicionar','propriedade'],['cadastrar','imovel']));
  $this->assertSame(0.0,SemanticEvidence::score(['nao','adicionar','propriedade'],['cadastrar','imovel']));
 }
 public function test_conflicting_requirements(): void {
  $this->assertCount(1,SemanticEvidence::conflicts([['id'=>1,'answer'=>'O CPF é obrigatório.'],['id'=>2,'answer'=>'O CPF é opcional.']]));
 }
}
