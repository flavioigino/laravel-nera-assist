<?php
namespace Tests\Unit;
use App\Services\Knowledge\ConversationGuide;
use App\Services\NLP\TextNormalizer;
use App\Models\KnowledgeArticle;
use Tests\TestCase;
class ConversationContinuityTest extends TestCase {
 public function test_resume_previous_restart_and_finish(): void {
  $g=new ConversationGuide(new TextNormalizer());$a=new KnowledgeArticle(['title'=>'Cadastro','answer'=>'Abra o menu. Preencha os campos. Salve.']);$a->id=1;$s=[];
  foreach(['guided'=>1,'next'=>2,'simplify'=>2,'follow'=>2,'previous'=>1] as $mode=>$expected){$r=$g->direct($a,$mode,$s);$this->assertSame($expected,$r['progress']['current']);}
  $g->direct($a,'next',$s);$s=json_decode(json_encode($s),true);$this->assertSame(2,$g->direct($a,'guided',$s)['progress']['current']);
  $g->direct($a,'full',$s);$this->assertSame(2,$g->direct($a,'guided',$s)['progress']['current']);
  $this->assertSame(1,$g->direct($a,'restart',$s)['progress']['current']);$g->direct($a,'finish',$s);$this->assertFalse($s['guided']);
 }
}
