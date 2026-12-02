<?php
namespace Tests\Unit;
use App\Models\KnowledgeArticle;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextNormalizer;
use Tests\TestCase;
class ConversationUniversalTest extends TestCase {
 public function test_multiple_domains_without_json(): void {
  $g=new ConversationGuide(new TextNormalizer());
  foreach(['Estoque'=>'Importe a planilha e valide os registros. O sistema atualiza o saldo.','Escola'=>'Selecione a turma e registre a frequência. Cada registro possui uma data.','Financeiro'=>'Calcule o total e confirme o pagamento. Somente usuários autorizados podem confirmar.'] as $title=>$answer){
   $a=new KnowledgeArticle(compact('title','answer'));$a->id=1;$s=[];
   $this->assertCount(1,$g->plan($a)['steps']);$this->assertCount(1,$g->plan($a)['notes']);
   $this->assertStringContainsString('Como executar',$g->direct($a,'follow',$s)['answer']);
  }
 }
 public function test_fields_and_alternatives(): void {
  $g=new ConversationGuide(new TextNormalizer());$a=new KnowledgeArticle(['title'=>'Cadastro','answer'=>'Selecione tipo, finalidade (venda, aluguel ou temporada) e situação.']);$a->id=1;$s=[];
  $r=$g->direct($a,'follow',$s);$this->assertStringContainsString('- finalidade (venda, aluguel ou temporada)',$r['answer']);
  $a->answer='Use a opção A ou clique na opção B.';$s=[];$r=$g->direct($a,'follow',$s);$this->assertStringNotContainsString('Como executar',$r['answer']);
 }
}
