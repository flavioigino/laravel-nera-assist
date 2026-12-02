<?php
namespace App\Services\NLP;
use Illuminate\Support\Facades\DB;
class TextProcessor {
 public const TABLES=['vocabulary','synonyms','dictionary_entries','stop_words','abbreviations','spelling_corrections','intents','intent_patterns'];
 public function __construct(private TextNormalizer $normalizer) {}
 private array $ruleCache=[];
 private function rules(string $table, ?int $product): array {
 $key=$table.':'.($product??'global'); if(isset($this->ruleCache[$key]))return $this->ruleCache[$key];
 $rows=DB::table($table)->where('is_active',true)->where(function($q)use($product){$q->whereNull('product_id');if($product!==null)$q->orWhere('product_id',$product);})->orderByRaw('CASE WHEN product_id IS NULL THEN 0 ELSE 1 END')->orderBy('id')->get();
 $map=[];foreach($rows as $row)$map[$this->normalizer->normalize($row->term)]=$row->value??'';return $this->ruleCache[$key]=$map;
 }
 private function replace(string $text,array $rules): string {
 $rules=array_filter($rules,fn($k)=>$k!=='',ARRAY_FILTER_USE_KEY);
 uksort($rules,fn($a,$b)=>strlen($b)<=>strlen($a));
 if(!$rules)return $text;
 // Single pass: replacements are not recursively expanded.
 $pattern='/(?<![a-z0-9])(?:'.implode('|',array_map(fn($s)=>preg_quote($s,'/'),array_keys($rules))).')(?![a-z0-9])/';
 return preg_replace_callback($pattern,fn($m)=>$this->normalizer->normalize($rules[$m[0]]),$text)??$text;
 }
 public function process(string $text,?int $product=null): array {
 $normalized=$this->normalizer->normalize($text);
 $expanded=$this->replace($normalized,$this->rules('abbreviations',$product));
 $corrected=$this->replace($expanded,$this->rules('spelling_corrections',$product));
 $canonical=$this->replace($corrected,$this->rules('synonyms',$product));
 $stop=$this->rules('stop_words',$product);$tokens=explode(' ',$canonical);$removed=[];$kept=[];
 foreach($tokens as $token){if($token==='')continue;if(isset($stop[$token])&&!in_array($token,['nao','sem','nem','nunca','jamais'],true))$removed[]=$token;else $kept[]=$token;}
 $terms=implode(' ',$kept);$intents=$this->rules('intents',$product);$matches=[];
 foreach($this->rules('intent_patterns',$product) as $pattern=>$code){if(isset($intents[$code])&&str_contains(' '.$terms.' ',' '.$pattern.' '))$matches[$code]=max($matches[$code]??0,strlen($pattern));}
 arsort($matches);$intent=null;if($matches){$scores=array_values($matches);if(count($scores)===1||$scores[0]>$scores[1])$intent=array_key_first($matches);}
 if(array_intersect($kept,['nao','sem','nem','nunca','jamais']))$intent=null;
 $definitions=[];foreach($this->rules('dictionary_entries',$product) as $term=>$definition)if(str_contains(' '.$terms.' ',' '.$term.' '))$definitions[$term]=$definition;
 $known=[];foreach($this->rules('vocabulary',$product) as $term=>$value)if(str_contains(' '.$terms.' ',' '.$term.' '))$known[]=$term;
 return compact('normalized','expanded','corrected','canonical','removed','kept','terms','intent','matches','definitions','known');
 }
}
