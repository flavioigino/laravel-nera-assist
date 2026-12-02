<?php
namespace App\Services\Knowledge;
class Ranker {
 public function score(array $query, array $candidate): float {
  $q=array_values(array_unique($query)); $c=array_values(array_unique($candidate));
  if (!$q || !$c) return 0;
  $neg=['nao','sem','nem','nunca','jamais'];
  if (array_diff(array_intersect($q,$neg),array_intersect($c,$neg)) || array_diff(array_intersect($c,$neg),array_intersect($q,$neg))) return 0;
  if ($query===$candidate) return 1;
  $common=count(array_intersect($q,$c));
  return 2*$common/(count($q)+count($c));
 }
}
