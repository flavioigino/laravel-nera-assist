<?php
namespace App\Http\Controllers;
use App\Services\Learning\LearningSupervisor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
class LearningReviewController extends Controller {
 public function show(int $id){Gate::authorize('learning.review');$s=DB::table('learning_suggestions')->where('id',$id)->first();abort_unless($s,404);$etag=hash('sha256',json_encode($s,JSON_THROW_ON_ERROR));$categories=DB::table('knowledge_categories as c')->join('product_modules as m','m.id','=','c.product_module_id')->where('m.product_id',$s->product_id)->when($s->module_id!==null,fn($q)=>$q->where('m.id',$s->module_id))->get(['c.id','c.name']);$events=DB::table('learning_revisions')->where('suggestion_id',$id)->latest('id')->get();$article=DB::table('knowledge_articles')->where('id',$s->article_id)->first();return view('learning.review',compact('s','etag','categories','events','article'));}
 public function decide(Request $r,int $id,LearningSupervisor $service){Gate::authorize('learning.review');$data=$r->validate(['action'=>'required|in:approve,reject,revert','etag'=>'required|string|size:64','text'=>'nullable|string|max:255','category_id'=>'nullable|integer','note'=>'nullable|string|max:500']);$service->decide($id,$data['action'],$data);return redirect()->route('learning.review',$id)->with('status','Decisão registrada.');}
}
