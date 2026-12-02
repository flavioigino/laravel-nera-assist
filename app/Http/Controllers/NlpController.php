<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\NLP\{TextNormalizer,TextProcessor};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\ValidationException;
class NlpController extends Controller {
 private function resource(Request $r): string {return explode('.',$r->route()->getName())[0];}
 private function table(Request $r): string { $table=str_replace('-','_',$this->resource($r));abort_unless(in_array($table,TextProcessor::TABLES,true),404);return $table; }
 private function auth(Request $r,string $action): void {Gate::authorize($this->resource($r).'.'.$action);}
 private function item(Request $r,$id){return DB::table($this->table($r))->where('id',$id)->first()??abort(404);}
 public function index(Request $r){$this->auth($r,'index');$resource=$this->resource($r);$q=$r->validate(['q'=>'nullable|string|max:100'])['q']??'';$items=DB::table($this->table($r))->when($q!=='',fn($b)=>$b->where('term','like','%'.$q.'%'))->orderBy('term')->paginate(20)->withQueryString();$products=Product::pluck('name','id');return view('nlp.index',compact('resource','items','q','products'));}
 public function create(Request $r){$this->auth($r,'create');return $this->form($r,null);}
 public function edit(Request $r,$id){$this->auth($r,'edit');return $this->form($r,$this->item($r,$id));}
 public function show(Request $r,$id){$this->auth($r,'show');return $this->form($r,$this->item($r,$id),true);}
 private function form(Request $r,$item,bool $readonly=false){return view('nlp.form',['resource'=>$this->resource($r),'item'=>$item,'readonly'=>$readonly,'products'=>Product::orderBy('name')->get()]);}
 public function store(Request $r){$this->auth($r,'store');return $this->save($r,null);}
 public function update(Request $r,$id){$this->auth($r,'update');$this->item($r,$id);return $this->save($r,$id);}
 private function save(Request $r,$id){$table=$this->table($r);$d=$r->validate(['product_id'=>'nullable|integer|exists:products,id','term'=>'required|string|max:190','value'=>in_array($table,['synonyms','abbreviations','spelling_corrections','intent_patterns','dictionary_entries'])?'required|string|max:2000':'nullable|string|max:2000','is_active'=>'required|boolean']);$n=app(TextNormalizer::class);$d['term']=$n->normalize($d['term']);if($d['term']===''||strlen($d['term'])>190)throw ValidationException::withMessages(['term'=>'Termo normalizado inválido.']);if(in_array($table,['synonyms','abbreviations','spelling_corrections','intent_patterns'])){$d['value']=$n->normalize($d['value']);if($d['value']===''||strlen($d['value'])>190)throw ValidationException::withMessages(['value'=>'Destino inválido.']);}if($table==='stop_words'&&(str_contains($d['term'],' ')||in_array($d['term'],['nao','sem','nem','nunca','jamais'])))throw ValidationException::withMessages(['term'=>'Use uma palavra que não seja de negação.']);$d['product_id']=$d['product_id']??null;$d['value']=$d['value']??null;
 if(DB::table($table)->where('product_id',$d['product_id'])->where('term',$d['term'])->when($id!==null,fn($q)=>$q->where('id','!=',$id))->exists())throw ValidationException::withMessages(['term'=>'Termo já cadastrado neste escopo.']);$d['updated_at']=now();if($id===null)DB::table($table)->insert($d+['created_at'=>now()]);else DB::table($table)->where('id',$id)->update($d);return redirect()->route($this->resource($r).'.index')->with('status','Registro salvo.');}
 public function destroy(Request $r,$id){$this->auth($r,'destroy');$this->item($r,$id);DB::table($this->table($r))->where('id',$id)->delete();return redirect()->route($this->resource($r).'.index')->with('status','Registro excluído.');}
 public function lab(Request $r,TextProcessor $processor){Gate::authorize('text-lab.index');$result=null;$data=[];if($r->isMethod('post')){$data=$r->validate(['question'=>'required|string|max:1000','product_id'=>'nullable|integer|exists:products,id']);$result=$processor->process($data['question'],isset($data['product_id'])?(int)$data['product_id']:null);}return view('nlp.lab',['products'=>Product::orderBy('name')->get(),'result'=>$result,'data'=>$data]);}
}
