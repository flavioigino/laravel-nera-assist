<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
class NeraAssistChatController extends Controller {
 private function key(Request $r): string {return 'nera_assist.'.hash('sha256',(string)$r->user()->getAuthIdentifier());}
 private function send(string $path,array $data) {
  $url=rtrim((string)config('nera-assist.url'),'/'); $token=config('nera-assist.token');
  if (!$url || !$token || (!str_starts_with($url,'https://') && !app()->environment('local','testing'))) abort(503,'Assistente indisponível.');
  try {$res=Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(15)->withOptions(['allow_redirects'=>false])->post($url.'/api/v1/'.$path,$data);} catch(ConnectionException $e){abort(503,'Assistente indisponível.');}
  if(!$res->successful()) abort($res->status()===429?429:502,'Assistente indisponível.');
  $json=$res->json(); if(!is_array($json)) abort(502); return $json;
 }
 public function ask(Request $r){
  $d=$r->validate(['question'=>'required|string|max:1000']); $key=$this->key($r); $state=$r->session()->get($key,[]);
  $result=$this->send('ask',['question'=>$d['question'],'conversation_id'=>$state['conversation']??null,'version'=>config('nera-assist.version')]);
  if(!isset($result['conversation_id'],$result['message_id'],$result['status']) || !\Illuminate\Support\Str::isUuid($result['message_id']) || !\Illuminate\Support\Str::isUuid($result['conversation_id'])) abort(502);
  $state['conversation']=$result['conversation_id']; $state['messages']=array_slice(array_merge($state['messages']??[],[$result['message_id']]),-100); $r->session()->put($key,$state);
  $payload=['message_id'=>$result['message_id'],'status'=>$result['status'],'answer'=>$result['answer']??null,'support_required'=>$result['support_required']??true,'context_trace'=>$result['context_trace']??null];
  if(!$r->accepts('application/x-ndjson') || !str_contains((string)$r->header('Accept'),'application/x-ndjson')) return response()->json($payload);
  return response()->stream(function()use($payload){
   $emit=static function(array $event){echo json_encode($event,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";if(ob_get_level())ob_flush();flush();};
   foreach(mb_str_split((string)$payload['answer'],96) as $chunk){if(connection_aborted())return;$emit(['type'=>'delta','text'=>$chunk]);}
   $emit(['type'=>'done','result'=>$payload]);
  },200,['Content-Type'=>'application/x-ndjson; charset=UTF-8','Cache-Control'=>'no-cache, no-transform','X-Accel-Buffering'=>'no']);
 }
 public function feedback(Request $r){$d=$r->validate(['message_id'=>'required|uuid','helpful'=>'required|boolean']); abort_unless(in_array($d['message_id'],$r->session()->get($this->key($r).'.messages',[]),true),404); $this->send('messages/'.$d['message_id'].'/feedback',['helpful'=>$d['helpful']]); return response()->json(['saved'=>true]);}
 public function reset(Request $r){$r->session()->forget($this->key($r));return response()->json(['reset'=>true]);}
}
