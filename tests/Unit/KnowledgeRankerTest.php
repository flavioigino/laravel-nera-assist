<?php
namespace Tests\Unit;
use App\Services\Knowledge\Ranker;
use PHPUnit\Framework\TestCase;
class KnowledgeRankerTest extends TestCase {
 public function test_exact_and_negation(): void {
  $r=new Ranker();
  $this->assertSame(1.0,$r->score(['cadastrar','imovel'],['cadastrar','imovel']));
  $this->assertSame(0.0,$r->score(['nao','cadastrar','imovel'],['cadastrar','imovel']));
  $this->assertSame(0.0,$r->score(['excluir'],['cadastrar']));
 }
}
