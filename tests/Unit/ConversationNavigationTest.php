<?php
namespace Tests\Unit;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextNormalizer;
use App\Models\KnowledgeArticle;
use Tests\TestCase;
class ConversationNavigationTest extends TestCase {
 public function test_contract_navigation(): void {
  $g=new ConversationGuide(new TextNormalizer());
  $a=new KnowledgeArticle(['title'=>'Contrato','answer'=>'Acesse Modelos. Informe o título. Crie cláusulas. Use Remover cláusula ou desligue Ativa. Em Campos automáticos disponíveis, clique na variável desejada e cole no texto. Salve. Cada gravação incrementa a versão. Somente administradores podem editar.']);$a->id=1;$s=[];
  $this->assertCount(6,$g->steps($a));
  foreach(['Aprender passo a passo'=>1,'Ir para a última etapa'=>6,'5 de 8'=>5,'Voltar duas etapas'=>3,'Quero esclarecer a etapa 5 de 8'=>5,'Etapa 99'=>5,'Continuar'=>5] as $q=>$expected){$r=$g->direct($a,$g->intent($q),$s,$q);$this->assertSame($expected,$r['progress']['current']);}
  $q='Explicar melhor';$r=$g->direct($a,$g->intent($q),$s,$q);$this->assertStringContainsString('Cole no texto',$r['answer']);
  $r=$g->direct($a,$g->intent($q),$s,$q);$this->assertStringContainsString('Não encontrei',$r['answer']);
  $g->direct($a,'full',$s);$this->assertSame(5,$g->direct($a,'guided',$s)['progress']['current']);
 }
}
