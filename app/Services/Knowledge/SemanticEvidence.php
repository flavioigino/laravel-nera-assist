<?php
namespace App\Services\Knowledge;

/** Conservative local semantic features; no external model or invented facts. */
class SemanticEvidence {
 private const GROUPS=[['cadastrar','cadastro','registrar','registro','incluir','adicionar','criar','inserir'],['editar','alterar','modificar','atualizar'],['excluir','remover','apagar','deletar'],['consultar','buscar','pesquisar','localizar','encontrar'],['obrigatorio','obrigatoria','obrigatorios','obrigatorias','necessario','necessaria'],['opcional','facultativo','facultativa'],['imovel','imoveis','propriedade','propriedades'],['usuario','usuarios'],['pessoa','pessoas'],['contrato','contratos'],['cidade','cidades'],['bairro','bairros'],['condominio','condominios'],['lead','leads']];
 public static function concepts(array $tokens): array {
  $out=[];foreach($tokens as $t){if(in_array($t,['como','qual','quais','onde','o','a','os','as','um','uma','de','do','da','dos','das','no','na','em','para','por','e','que','eu','posso','faco','fazer','novo','nova','sistema'],true))continue;foreach(self::GROUPS as $g)if(in_array($t,$g,true)){$t=$g[0];break;}$out[]=$t;}return array_values(array_unique($out));
 }
 public static function score(array $q,array $c): float {
  $q=self::concepts($q);$c=self::concepts($c);if(count($q)<2||count($c)<2)return 0;
  return (new Ranker)->score($q,$c);
 }
 public static function conflicts(array $sources): array {
  $claims=[];$conflicts=[];
  foreach($sources as $s){foreach(preg_split('/[\r\n.!?;]+/u',$s['answer']) as $sentence){
   if(!preg_match('/^\s*(?:o |a |os |as )?(.{2,100}?)\s+(?:é|são|e|sao)\s+(não obrigatório|não obrigatória|obrigatóri[oa]s?|opciona(?:l|is)|facultativ[oa]s?)\s*$/iu',trim($sentence),$m))continue;
   $key=mb_strtolower(trim($m[1]));$pol=preg_match('/^obrigat/iu',$m[2])?'required':'optional';
   foreach($claims[$key]??[] as $old)if($old['polarity']!==$pol)$conflicts[]=['subject'=>$key,'articles'=>[$old['id'],$s['id']],'claims'=>[$old['text'],trim($sentence)]];
   $claims[$key][]=['id'=>$s['id'],'polarity'=>$pol,'text'=>trim($sentence)];
  }}return $conflicts;
 }
}
