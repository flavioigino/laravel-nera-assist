<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\Knowledge\KnowledgeEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class KnowledgeEngineController extends Controller {
 public function lab(Request $request,KnowledgeEngine $engine){
  Gate::authorize('engine-lab.index'); $result=null; $data=[];
  if($request->isMethod('post')){
   $data=$request->validate(['question'=>'required|string|max:1000','product_id'=>'required|integer|exists:products,id','module_id'=>['nullable','integer',Rule::exists('product_modules','id')->where('product_id',$request->input('product_id'))],'version'=>'nullable|string|max:100']);
   $result=$engine->search($data['question'],(int)$data['product_id'],isset($data['module_id'])?(int)$data['module_id']:null,$data['version']??null);
  }
  return view('engine.lab',['products'=>Product::orderBy('name')->get(),'modules'=>DB::table('product_modules')->orderBy('name')->get(),'result'=>$result,'data'=>$data]);
 }
}
