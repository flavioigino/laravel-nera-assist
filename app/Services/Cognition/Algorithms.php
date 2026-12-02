<?php
namespace App\Services\Cognition;
class Algorithms {
 public static function chunks(string $s):array {$words=preg_split('/\s+/u',trim($s),-1,PREG_SPLIT_NO_EMPTY);$out=[];for($i=0;$i<count($words);$i+=160){$out[]=implode(' ',array_slice($words,$i,200));if($i+200>=count($words))break;}return $out;}
 public static function cosine(array $a,array $b):float {if(count($a)!==count($b)||!$a)return 0;$dot=$x=$y=0;foreach($a as $i=>$v){$dot+=$v*$b[$i];$x+=$v*$v;$y+=$b[$i]*$b[$i];}return $x&&$y?$dot/sqrt($x*$y):0;}
 public static function lexical(string $a,string $b):float {$tokens=fn($s)=>array_unique(preg_split('/[^\pL\pN]+/u',mb_strtolower($s),-1,PREG_SPLIT_NO_EMPTY));$x=$tokens($a);return count(array_intersect($x,$tokens($b)))/max(1,count($x));}
 public static function dependencies(array $edges):array {$out=[];$active=[];$done=[];$visit=function($n)use(&$visit,&$out,&$active,&$done,$edges){if(isset($active[$n]))throw new \RuntimeException('Dependency cycle');if(isset($done[$n]))return;$active[$n]=true;foreach($edges[$n]??[] as $p)$visit($p);unset($active[$n]);$done[$n]=true;$out[]=$n;};foreach(array_keys($edges) as $n)$visit($n);return $out;}
}
