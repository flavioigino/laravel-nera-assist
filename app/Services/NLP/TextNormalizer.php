<?php
namespace App\Services\NLP;
use Illuminate\Support\Str;
class TextNormalizer {
 public function normalize(string $text): string {
 return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($text,'pt'))));
 }
}
