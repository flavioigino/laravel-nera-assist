<?php
namespace Tests\Unit;
use App\Models\KnowledgeArticle;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextNormalizer;
use Tests\TestCase;
class ConversationDidacticsTest extends TestCase {
 public function test_actions_and_notes(): void {
  $g=new ConversationGuide(new TextNormalizer());
  $a=new KnowledgeArticle(['title'=>'Clonar','answer'=>'Clique em Clonar. O sistema abre Novo imóvel. As fotos não são copiadas. Revise os dados e salve. A ação é exclusiva do administrador.']);
  $p=$g->plan($a);$this->assertCount(2,$p['steps']);$this->assertCount(3,$p['notes']);
 }
 public function test_structured_field_explanation(): void {
  $g=new ConversationGuide(new TextNormalizer());$a=new KnowledgeArticle(['title'=>'Cadastro','answer'=>'Informe o título. Salve.']);$a->id=1;
  $a->conversation_content=['steps'=>[['instruction'=>'Informe o título.','fields'=>['Título'=>'Obrigatório, até 150 caracteres.']],['instruction'=>'Salve.']],'rules'=>['Cada gravação incrementa a versão.']];
  $s=[];$r=$g->direct($a,'follow',$s,'Qual o título?');$this->assertStringContainsString('150 caracteres',$r['answer']);$this->assertSame(1,$r['progress']['current']);$this->assertCount(1,$g->plan($a)['notes']);
 }
}
