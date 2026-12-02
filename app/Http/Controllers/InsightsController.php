<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use App\Models\KnowledgeArticle;
class InsightsController extends Controller {
 public function index(Request $r) {
  Gate::authorize('insights.index');
  $d=$r->validate(['days'=>'nullable|in:7,30,90','product_id'=>'nullable|integer|exists:products,id','installation_id'=>'nullable|integer|exists:installations,id']);
  $days=(int)($d['days']??30);
  $q=DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')->join('installations as i','i.id','=','c.installation_id')->where('m.created_at','>=',now()->subDays($days))->when($d['product_id']??null,fn($q,$v)=>$q->where('i.product_id',$v))->when($d['installation_id']??null,fn($q,$v)=>$q->where('i.id',$v));
  $stats=(clone $q)->selectRaw("COUNT(*) as total, SUM(CASE WHEN m.status = 'answered' THEN 1 ELSE 0 END) as answered, SUM(CASE WHEN m.status = 'uncertain' THEN 1 ELSE 0 END) as uncertain, SUM(CASE WHEN m.status = 'unanswered' THEN 1 ELSE 0 END) as unanswered, SUM(CASE WHEN m.helpful = 1 THEN 1 ELSE 0 END) as positive, SUM(CASE WHEN m.helpful = 0 THEN 1 ELSE 0 END) as negative")->first();
  $ranking=(clone $q)->join('knowledge_articles as a','a.id','=','m.article_id')->where('m.status','answered')->groupBy('a.id','a.title')->selectRaw('a.id,a.title,COUNT(*) as total')->orderByDesc('total')->limit(10)->get();
  $clients=(clone $q)->groupBy('i.id','i.name')->selectRaw("i.id,i.name,COUNT(*) as total,SUM(CASE WHEN m.status = 'answered' THEN 1 ELSE 0 END) as answered")->orderByDesc('total')->limit(20)->get();
  $products=DB::table('products')->orderBy('name')->get(['id','name']);
  $installations=DB::table('installations')->orderBy('name')->get(['id','name']);
  return view('insights.index',compact('stats','ranking','clients','products','installations','days','d'));
 }
 public function conversations(Request $r) {
  Gate::authorize('conversations.index');
  $d=$r->validate(['status'=>'nullable|in:answered,uncertain,unanswered','installation_id'=>'nullable|integer|exists:installations,id']);
  $messages=DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')->join('installations as i','i.id','=','c.installation_id')->when($d['status']??null,fn($q,$v)=>$q->where('m.status',$v))->when($d['installation_id']??null,fn($q,$v)=>$q->where('i.id',$v))->select('m.id','m.question','m.status','m.helpful','m.created_at','i.name')->orderByDesc('m.created_at')->orderBy('m.id')->paginate(25)->withQueryString();
  return view('insights.conversations',compact('messages','d')+['installations'=>DB::table('installations')->orderBy('name')->get(['id','name'])]);
 }
 public function show(string $id) {
  Gate::authorize('conversations.show');
  $message=DB::table('conversation_messages as m')->join('conversations as c','c.id','=','m.conversation_id')->join('installations as i','i.id','=','c.installation_id')->where('m.id',$id)->select('m.*','i.name','i.product_id')->first()??abort(404);
  $history=DB::table('conversation_messages')->where('conversation_id',$message->conversation_id)->orderBy('created_at')->orderBy('id')->paginate(25);
  $categories=DB::table('knowledge_categories as k')->join('product_modules as p','p.id','=','k.product_module_id')->where('p.product_id',$message->product_id)->select('k.id','k.name','p.name as module')->orderBy('p.name')->orderBy('k.name')->get();
  return response()->view('insights.show',compact('message','history','categories'))->header('Cache-Control','no-store');
 }
 public function draft(Request $r,string $id) {
  Gate::authorize('conversations.show');Gate::authorize('knowledge-articles.store');
  $d=$r->validate(['category_id'=>'required|integer','title'=>'required|string|max:255','answer'=>'required|string|max:50000']);
  $article=DB::transaction(function()use($r,$id,$d){
   $m=DB::table('conversation_messages')->where('id',$id)->lockForUpdate()->first()??abort(404);
   abort_unless(in_array($m->status,['uncertain','unanswered'],true),422);
   $product=DB::table('conversations as c')->join('installations as i','i.id','=','c.installation_id')->where('c.id',$m->conversation_id)->value('i.product_id');
   abort_unless(DB::table('knowledge_categories as k')->join('product_modules as p','p.id','=','k.product_module_id')->where('k.id',$d['category_id'])->where('p.product_id',$product)->exists(),422);
   $a=KnowledgeArticle::create(['knowledge_category_id'=>$d['category_id'],'title'=>$d['title'],'answer'=>$d['answer'],'status'=>'draft','priority'=>0,'user_id'=>$r->user()->id]);
   $a->revisions()->create(['user_id'=>$r->user()->id,'snapshot'=>$a->load('questions','keywords','tags')->toArray()]);return $a;
  });
  return redirect()->route('conversations.show',$id)->with('status','Rascunho criado: #'.$article->id.'. Revise antes de publicar.');
 }
}
