<?php
namespace Tests\Unit;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextNormalizer;
use App\Models\KnowledgeArticle;
use Tests\TestCase;
class ConversationGuideTest extends TestCase {
 public function test_contextual_sequence(): void {
  $g=new ConversationGuide(new TextNormalizer());$a=new KnowledgeArticle(['title'=>'Cadastrar imóvel','answer'=>'Acesse Imóveis. Clique em Novo imóvel. Salve.']);$a->id=1;$state=[];
  $this->assertSame('simplify',$g->intent('Não entendi sua resposta sobre imóveis'));
  $this->assertSame('no_error',$g->intent('Não tem erro, é dúvida que tenho'));
  $r=$g->direct($a,'simplify',$state);$this->assertStringContainsString('Acesse Imóveis',$r['answer']);
  $r=$g->direct($a,'next',$state);$this->assertStringContainsString('Clique em Novo imóvel',$r['answer']);
  $r=$g->direct($a,'full',$state);$this->assertSame($a->answer,$r['answer']);
  $this->assertSame('support',$g->intent('Quero falar com suporte'));
 }
}
