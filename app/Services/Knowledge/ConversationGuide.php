<?php
namespace App\Services\Knowledge;
use App\Models\KnowledgeArticle;
use App\Services\NLP\TextNormalizer;
use App\Services\Search\Concepts;
class ConversationGuide {
 public function __construct(private TextNormalizer $normalizer) {}
 public function intent(string $q): string {
  $q=$this->normalizer->normalize($q);
  $explain=preg_match('/\b(explicar|explique|esclarecer|esclareca|detalhar|detalhe|duvida|entender)\b/',$q);
  if(preg_match('/\b(?:etapa|passo) (\d+)(?: de (\d+))?\b/',$q,$m)||preg_match('/^(\d+)(?: de (\d+))?$/',$q,$m))return ($explain?'explain:':'goto:').$m[1].(isset($m[2])?':'.$m[2]:'');
  if(preg_match('/^(voltar|retroceder|avancar) (\d+|um|uma|dois|duas|tres|quatro|cinco) (?:etapas?|passos?)$/',$q,$m))return 'relative:'.(($m[1]==='avancar'?1:-1)*(int)(['um'=>1,'uma'=>1,'dois'=>2,'duas'=>2,'tres'=>3,'quatro'=>4,'cinco'=>5][$m[2]]??$m[2]));
  if(preg_match('/^(?:ir para |voltar para )?(?:o inicio|a primeira etapa|primeira etapa)$/',$q))return 'goto:1';
  if(preg_match('/^(?:ir para )?(?:a ultima etapa|ultima etapa|o final)$/',$q))return 'last';
  if($explain&&preg_match('/\b(?:etapa|passo) anterior\b/',$q))return 'explain_previous';
  foreach(['support'=>'\b(quero falar com|falar com (um |uma )?(suporte|atendente|humano|pessoa|alguem)|atendimento humano|atendente|quero whatsapp|fala comigo)\b','thanks'=>'^(muito )?(obrigad[oa]|brigad[oa]|valeu|vlw|resolveu|tchau|ate mais|ate logo|ate breve|falou|flw)( pela ajuda| por tudo| resolveu| ajudou)?$','no_error'=>'\b(nao tem erro|nao ha erro|nao e erro|sem erro|e duvida)\b','simplify'=>'\b(nao entendi|nao compreendi|resumir|resuma|explique melhor|mais simples|nao resolveu|nao ajudou)\b','restart'=>'^(comecar novamente|reiniciar|voltar ao inicio)$','previous'=>'^(etapa anterior|voltar|passo anterior)$','finish'=>'^(ja consegui|concluir|finalizar procedimento)$','new_topic'=>'^(tenho outra duvida|mudar de assunto)$','next'=>'^(proxima etapa|e depois|ja fiz isso|sim ja encontrei|ja fiz|feito|proximo passo)$','guided'=>'^(aprender passo a passo|continuar|quero entender todo o cadastro|passo a passo)$','full'=>'^(ver procedimento completo|resposta completa)$','follow'=>'^(como faco isso|como assim|na hora de salvar|e agora|explicar melhor|detalhar etapa)$'] as $intent=>$pattern) if(preg_match('/'.$pattern.'/',$q))return $intent;
  return 'search';
 }

 /**
  * Agradecimento/despedida. O marcador {nome} é trocado pelo chat por ", Fulano" (ou por nada),
  * então o nome do usuário nunca chega a este servidor.
  */
 public function farewell(string $question): string {
  $bye=preg_match('/\b(tchau|ate mais|ate logo|ate breve|falou|flw)\b/',$this->normalizer->normalize($question))===1;
  $thanks=['De nada{nome}! 😊 Foi um prazer ajudar. Se surgir outra dúvida, é só voltar aqui.','Por nada{nome}! Fico feliz em ter ajudado. Conte comigo sempre que precisar.','Disponha{nome}! Qualquer dúvida sobre o sistema, estou por aqui. Bom trabalho!'];
  $byes=['Até logo{nome}! 👋 Foi um prazer ajudar. Volte sempre que precisar.','Até a próxima{nome}! Estarei por aqui quando surgir outra dúvida. Bom trabalho!','Tchau{nome}! 😊 Conte comigo sempre que precisar.'];
  $set=$bye?$byes:$thanks;
  return $set[random_int(0,count($set)-1)];
 }

 /** A pergunta fala do assunto do artigo em andamento? (evita tratar "iptu" como dúvida de campo de outro tema) */
 public function relatesTo(KnowledgeArticle $a,string $question): bool {
  $asked=Concepts::of(preg_split('/\s+/',trim($this->normalizer->normalize($question)))?:[],true);
  if(!$asked)return true;
  $text=$this->normalizer->normalize($a->title.' '.$a->answer.' '.json_encode($this->content($a),JSON_UNESCAPED_UNICODE));
  return (bool)array_intersect($asked,Concepts::of(preg_split('/\s+/',$text)?:[],true));
 }
 public function scope(int $product,?int $module,?string $version){return KnowledgeArticle::query()->where('status','published')->whereHas('category.module',fn($q)=>$q->where('product_id',$product)->when($module,fn($q)=>$q->whereKey($module)))->where(fn($q)=>$q->whereNull('version')->orWhere('version','')->when($version!==null,fn($q)=>$q->orWhere('version',$version)));}
 private function content(KnowledgeArticle $a): array {
  $raw=$a->conversation_content??null;
  return is_array($raw)?$raw:(is_string($raw)?(json_decode($raw,true)?:[]):[]);
 }
 private const ACTIONS='acesse|abra|clique|informe|selecione|escolha|preencha|complete|adicione|crie|revise|salve|use|cadastre|localize|inclua|ajuste|cole|digite|confirme|remova|desligue|ative|vincule|envie|gere|consulte|registre|altere|mova|edite|exclua|marque|defina|pressione|aguarde|verifique|importe|exporte|calcule|compare|execute|configure|instale|conecte|anexe|baixe|imprima|solicite|aprove|rejeite|repita|arraste|copie|insira|pesquise|filtre|ordene|atualize|finalize|valide|escaneie|separe|conte|receba|transfira|confira|certifique|observe|acione|inicie|conclua|faca|siga|retorne|busque|procure|habilite|desabilite|visualize|acompanhe|leia|anote|navegue|desmarque|desative|reative|reenvie|reduza|escreva|tente|experimente';
 private function noteKind(string $body): ?string {
  $n=$this->normalizer->normalize($body);
  if($this->isAction($body))return null;
  if(preg_match('/^(somente|apenas|exclusivamente)\b|\b(permissao|restrit[oa]|exclusiv[oa]|autorizad[oa]s?|privilegios|credenciais|acesso permitido)\b/',$n))return 'Permissões e requisitos';
  if(preg_match('/\b(obrigatori[oa]s?|opciona(?:l|is)|exige|requer|depende|necessari[oa]|deve[m]?|nao pode[m]?|limite|minimo|maximo|permitid[oa]s?)\b/',$n))return 'Regras e validações';
  return 'Observações';
 }
 private function isAction(string $body): bool {
  $n=$this->normalizer->normalize($body);
  if(preg_match('/^(?:\d+ )?(?:'.self::ACTIONS.')\b/',$n))return true;
  // Contextual introductions may precede an imperative, but descriptive sentences are not commands.
  return (bool)preg_match('/^(?:em|na|no|nas|nos|para|apos|depois de|antes de|se|quando|caso)\b/',$n)&&preg_match('/,\s*(?:'.self::ACTIONS.')\b/iu',$body);
 }
 private function splitOutside(string $text,string $pattern): array {
  $parts=[];$start=0;$depth=0;$quote=null;
  preg_match_all('/./us',$text,$chars,PREG_OFFSET_CAPTURE);
  foreach($chars[0] as [$c,$pos]){
   if($quote!==null){if($c===$quote)$quote=null;continue;}
   if(in_array($c,['"','“','«'],true)){$quote=['"'=>'"','“'=>'”','«'=>'»'][$c];continue;}
   if(in_array($c,['(','[','{'],true)){$depth++;continue;}
   if(in_array($c,[')',']','}'],true)){$depth=max(0,$depth-1);continue;}
   if(!$depth&&$pos>=$start&&preg_match($pattern,substr($text,$pos),$m)){$parts[]=trim(substr($text,$start,$pos-$start));$start=$pos+strlen($m[0]);}
  }
  $parts[]=trim(substr($text,$start));return array_values(array_filter($parts,fn($v)=>$v!==''));
 }

 /**
  * Transforma o texto simples do artigo em etapas. Entende: numeração ("1 - Acesse"), marcadores,
  * listas de campos após uma instrução terminada em ":", títulos de seção (Boas práticas, Permissões...)
  * e ignora introduções ("siga os passos abaixo") e blocos de metadados (Perguntas, Palavras-chave).
  */
 private function parsePlain(string $answer,\Closure $addNote): array {
  $steps=[];$section=null;$skip=false;$first=true;$semi=[];
  $lines=preg_split('/\R/u',$answer)?:[];
  foreach($lines as $idx=>$raw){
   $line=trim($raw);if($line==='')continue;
   $marker=null;
   if(preg_match('/^\d+\s*[-.)–]\s*(.+)$/u',$line,$m)){$marker='num';$line=trim($m[1]);}
   elseif(preg_match('/^[-*•·]+\s*(.+)$/u',$line,$m)){$marker='bullet';$line=trim($m[1]);}
   $n=trim($this->normalizer->normalize($line));
   $wasFirst=$first;$first=false;
   $later=false;foreach(array_slice($lines,$idx+1) as $next)if(trim($next)!==''){$later=true;break;}
   $plainShort=$marker===null&&!preg_match('/[.:;!?,]$/u',$line)&&count(preg_split('/\s+/u',$line,-1,PREG_SPLIT_NO_EMPTY))<=6&&!$this->isAction($line)&&$later;
   if($plainShort&&preg_match('/^(boas praticas|permissoes( de acesso| e requisitos)?|requisitos|regras( e validacoes)?|validacoes|observacoes|importante|atencao|dicas?|perguntas( relacionadas)?|palavras chave|tags|fontes( e cobertura)?)$/',$n)){
    if(preg_match('/^(perguntas|palavras chave|tags|fontes)/',$n)){$skip=true;continue;}
    $skip=false;
    $section=str_starts_with($n,'permiss')||$n==='requisitos'?'Permissões e requisitos':(str_starts_with($n,'regra')||$n==='validacoes'?'Regras e validações':'Observações');
    continue;
   }
   if($skip)continue;
   if($plainShort&&$wasFirst)continue; // título solto na primeira linha
   // Introdução de lista ("siga os passos abaixo", com ":" ou "."): não é etapa nem observação.
   if((preg_match('/\b(passos? abaixo|siga os passos|como segue|a seguir)\b/',$n)||(substr($line,-1)===':'&&str_contains($n,'abaixo')))&&!preg_match('/\b(clique|selecione|preencha|acesse|abra)\b/',$n))continue;
   $last=$steps?array_key_last($steps):null;
   // Item de lista: o último item costuma terminar em "." mesmo sendo parte da lista ("...; Interesse / observações iniciais.").
   $shortLine=count(preg_split('/\s+/u',$line,-1,PREG_SPLIT_NO_EMPTY))<=8;
   if($last!==null&&(preg_match('/:$/u',$steps[$last]['body'])||!empty($steps[$last]['items']))&&($marker==='bullet'||($marker===null&&!$this->isAction($line)&&$shortLine&&(!preg_match('/[.!?]$/u',$line)||!empty($semi[$last]))))){
    $steps[$last]['items'][]=rtrim($line,';,. ');$semi[$last]=(bool)preg_match('/[;,]$/u',$line);continue;
   }
   foreach(preg_split('/(?<=[.!?])\s+/u',$line)?:[] as $part){
    $part=trim($part);if($part==='')continue;
    $kind=$this->noteKind($part);
    if($kind!==null||!$this->isAction($part)){$addNote($part,$section!==null?$section:($kind??'Observações'));}
    else $steps[]=['body'=>$part,'detail'=>null,'fields'=>[],'items'=>[]];
   }
  }
  return $steps;
 }
 public function plan(KnowledgeArticle $a): array {
  $content=$this->content($a);$steps=[];$notes=[];$groups=[];
  $addNote=function(string $body,string $kind)use(&$notes,&$groups){if(!in_array($body,$notes,true)){$notes[]=$body;$groups[$kind][]=$body;}};
  foreach(['notes'=>'Observações','rules'=>'Regras e validações','requirements'=>'Permissões e requisitos','permissions'=>'Permissões e requisitos'] as $key=>$kind){$values=$content[$key]??[];foreach(is_array($values)?$values:[$values] as $v)if(is_string($v)&&trim($v)!=='')$addNote(trim($v),$kind);}
  if(!empty($content['steps'])&&is_array($content['steps'])){
   foreach($content['steps'] as $entry){
    $body=is_string($entry)?trim($entry):(is_array($entry)?trim(implode("\n\n",array_filter([$entry['title']??null,$entry['instruction']??null],'is_string'))):'');
    if($body==='')continue;
    $kind=is_array($entry)?($entry['kind']??'action'):'action';
    if(in_array($kind,['note','rule','requirement','permission'],true)){$addNote($body,['note'=>'Observações','rule'=>'Regras e validações','requirement'=>'Permissões e requisitos','permission'=>'Permissões e requisitos'][$kind]);continue;}
    $steps[]=['body'=>$body,'detail'=>is_array($entry)&&is_string($entry['detail']??null)?$entry['detail']:null,'fields'=>is_array($entry)&&is_array($entry['fields']??null)?$entry['fields']:[]];
   }
  }
  if(!$steps)$steps=$this->parsePlain((string)$a->answer,$addNote);
  // Informational articles retain a readable single card, not fabricated actions.
  if(!$steps){$steps[]=['body'=>$a->answer,'detail'=>null,'fields'=>[]];$notes=[];$groups=[];}
  return ['steps'=>$steps,'notes'=>$notes,'groups'=>$groups];
 }
 public function steps(KnowledgeArticle $a): array {return array_column($this->plan($a)['steps'],'body');}
 private function explanation(array $entry,?string $question=null): string {
  $body=$entry['body'];$n=$this->normalizer->normalize($body);$q=$this->normalizer->normalize($question??'');
  $fields=[];foreach($entry['fields']??[] as $name=>$detail)if(is_string($name)&&is_string($detail)&&trim($detail)!=='')$fields[$name]=$detail;
  foreach($fields as $name=>$detail)if($q!==''&&str_contains(' '.$q.' ',' '.$this->normalizer->normalize($name).' '))return '**'.$name.'**: '.$detail;
  if(!empty($entry['detail']))return $entry['detail'];
  if($fields)return implode("\n",array_map(fn($k)=>'- '.$k.': '.$fields[$k],array_keys($fields)));
  // Keep alternatives and conditions intact; only split explicit sequential commands.
  if(!preg_match('/\b(ou|se|caso|exceto|salvo|desde que|a menos que)\b/',$n)){
   $parts=$this->splitOutside($body,'/^(?:;\s*|,\s*|\s+e\s+)(?=(?:'.self::ACTIONS.')\b)/iu');
   if(count($parts)>1&&!$this->isAction($parts[0])){$parts[1]=$parts[0].', '.$parts[1];array_shift($parts);}
   if(count($parts)>1)return "**Como executar**\n".implode("\n",array_map(fn($v,$i)=>($i+1).'. '.(function_exists('mb_strtoupper')?mb_strtoupper(mb_substr($v,0,1)).mb_substr($v,1):ucfirst($v)),$parts,array_keys($parts)));
   }
  if(preg_match('/^(.*?\b(?:informe|selecione|complete|preencha|insira|marque)\s+)(.+)$/iu',$body,$m)){
    $items=$this->splitOutside(rtrim($m[2],'.'),'/^(?:;\s*|,\s+|\s+e\s+)/u');
    if(count($items)>2&&!preg_match('/\b(?:se|caso|exceto|salvo)\b/',$n)){
     $lead=trim($m[1]);
     // "Preencha os campos do formulário nome, e-mail..." -> a expressão "os campos do formulário" é a introdução, não um item.
     if(preg_match('/^((?:os |as )?(?:campos?|dados)(?: (?:do|da|de|dos|das) \p{L}+)?):?\s+(?!(?:do|da|de|dos|das|para|com)\b)(.+)$/iu',$items[0],$mm)){$lead.=' '.$mm[1];$items[0]=$mm[2];}
     return $lead.":\n".implode("\n",array_map(fn($v)=>'- '.$v,$items));
    }
   }
  return 'A base não contém detalhes adicionais para esta instrução. Siga o texto da etapa ou indique o campo específico que deseja esclarecer.';
 }
 public function direct(KnowledgeArticle $a,string $mode,array &$state,?string $question=null): array {
  $plan=$this->plan($a);$steps=$plan['steps'];$total=count($steps);
  $active=($state['guided']??false)&&($state['article']??null)==$a->id;
  $i=$active?min($total-1,max(0,(int)($state['step']??0))):0;
  $prevMode=$state['last_mode']??null;$state['last_mode']=$mode;
  // Preserve the original instruction when upgrading an in-progress legacy guide.
  if($active&&!isset($state['plan_revision'])){$legacy=array_values(array_filter(array_map('trim',preg_split('/(?<=[.!?])\s+|\R+/u',$a->answer)?:[])));$old=$legacy[(int)($state['step']??0)]??null;if($old!==null){$match=array_search($old,array_column($steps,'body'),true);if($match!==false)$i=$match;}}
  $actions=[];$answer=$a->answer;$progress=null;
  if($mode==='finish'){$state['guided']=false;unset($state['clarification']);
   $closings=['Procedimento encerrado{nome}. 🎉 Se precisar de mais alguma coisa, é só perguntar.','Pronto{nome}, procedimento concluído! Conte comigo para a próxima dúvida.','Tudo certo{nome}! Procedimento encerrado. Estou por aqui se precisar de mais alguma coisa.'];
   $answer=$closings[random_int(0,count($closings)-1)];}
  elseif($mode==='full'){$actions[]=$active?'Continuar':'Aprender passo a passo';}
  else {
   $notice='';$explain=in_array($mode,['simplify','follow','explain_previous'],true)||str_starts_with($mode,'explain:');
   if(preg_match('/^(goto|explain|relative):(-?\d+)(?::(\d+))?$/',$mode,$m)){
    $target=$m[1]==='relative'?$i+(int)$m[2]:(int)$m[2]-1;
    if($target<0||$target>=$total){$notice='Etapa inexistente. Escolha uma etapa de 1 a '.$total.'.';$explain=false;}else{$i=$target;if(isset($m[3])&&(int)$m[3]!==$total)$notice='O procedimento atual possui '.$total.' etapas.';}
   }elseif($mode==='restart')$i=0;
   elseif($mode==='last')$i=$total-1;
   elseif($mode==='guided'&&$active&&$prevMode==='guided')$i=min($total-1,$i+1);
   elseif($mode==='next'&&$active)$i=min($total-1,$i+1);
   elseif(in_array($mode,['previous','explain_previous'],true))$i=max(0,$i-1);
   $state['plan_revision']=1;$state['guided']=true;$state['step']=$i;$state['article']=$a->id;
   $body=$steps[$i]['body'];
   if(!empty($steps[$i]['items']))$body.="\n".implode("\n",array_map(fn($v)=>'- '.$v,$steps[$i]['items']));
   if($explain){
    $previous=$state['clarification']??[];$q=$this->normalizer->normalize($question??'');
    $repeat=($previous['step']??-1)===$i&&($previous['question']??null)===$q;
    $body.="\n\n**Explicação**\n".$this->explanation($steps[$i],$question);
    if($repeat||($mode==='follow'&&$q!==''&&!in_array($q,['explicar melhor','como faco isso','como assim'],true)))$body.="\n\nNão encontrei uma explicação adicional específica na base. Você pode indicar outro campo, escolher uma etapa ou consultar o procedimento completo.";
    else $body.="\n\nSe precisar, informe o nome do campo ou o número da etapa.";
    $state['clarification']=['step'=>$i,'question'=>$q];
   }else unset($state['clarification']);
   if($plan['notes']&&($i===0||$i===$total-1))foreach($plan['groups'] as $kind=>$items)$body.="\n\n**".$kind."**\n".implode("\n",array_map(fn($n)=>'- '.$n,$items));
   $answer='**'.$a->title.' — etapa '.($i+1).' de '.$total."**\n\n".($notice!==''?$notice."\n\n":'').$body;
   if($i>0)$actions[]='Etapa anterior';
   $actions[]=$i+1<$total?'Próxima etapa':'Concluir';
   $actions[]='Explicar melhor';$actions[]='Ver procedimento completo';$actions[]='Começar novamente';
   $progress=['current'=>$i+1,'total'=>$total];
  }
  return ['status'=>'answered','answer'=>$answer,'article_id'=>$a->id,'actions'=>$actions,'progress'=>$progress,'suggestions'=>[],'candidates'=>[],'truncated'=>false];
 }
}
