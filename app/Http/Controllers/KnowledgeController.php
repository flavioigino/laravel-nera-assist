<?php
namespace App\Http\Controllers;
use App\Models\{Product,ProductModule,KnowledgeCategory,KnowledgeTag,KnowledgeArticle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate,DB};
use Illuminate\Validation\{Rule,ValidationException};
class KnowledgeController extends Controller {
 private const MAP=['products'=>Product::class,'product-modules'=>ProductModule::class,'knowledge-categories'=>KnowledgeCategory::class,'knowledge-tags'=>KnowledgeTag::class,'knowledge-articles'=>KnowledgeArticle::class];
 private function resource(Request $r): string {return explode('.', $r->route()->getName())[0];}
 private function model(Request $r): string {return self::MAP[$this->resource($r)];}
 private function auth(Request $r,string $action): void {Gate::authorize($this->resource($r).'.'.$action);}
 private function item(Request $r,$id){return ($this->model($r))::findOrFail($id);}
 public function index(Request $r){$this->auth($r,'index');$resource=$this->resource($r);$q=$r->validate(['q'=>'nullable|string|max:100'])['q']??'';$field=$resource==='knowledge-articles'?'title':'name';$items=($this->model($r))::query()->when($q!=='',fn($b)=>$b->where($field,'like','%'.$q.'%'))->orderBy($field)->paginate(20)->withQueryString();return view('knowledge.index',compact('resource','items','q'));}
 public function show(Request $r,$id){$this->auth($r,'show');$item=$this->item($r,$id);$resource=$this->resource($r);return view('knowledge.show',compact('item','resource'));}
 public function create(Request $r){$this->auth($r,'create');return $this->form($r,null);}
 public function edit(Request $r,$id){$this->auth($r,'edit');return $this->form($r,$this->item($r,$id));}
 private function form(Request $r,$item){return view('knowledge.form',['resource'=>$this->resource($r),'item'=>$item,'products'=>Product::orderBy('name')->get(),'modules'=>ProductModule::with('product')->orderBy('name')->get(),'categories'=>KnowledgeCategory::with('module.product')->orderBy('name')->get(),'tags'=>KnowledgeTag::orderBy('name')->get()]);}
 public function store(Request $r){$this->auth($r,'store');return $this->save($r,null);}
 public function update(Request $r,$id){$this->auth($r,'update');return $this->save($r,$id);}
 private function save(Request $r,$id){$resource=$this->resource($r);DB::transaction(function()use($r,$id,$resource){$model=$this->model($r);$item=$id===null?new $model:$model::lockForUpdate()->findOrFail($id);$rules=match($resource){
 'products'=>['name'=>'required|string|max:255','slug'=>['required','alpha_dash:ascii','max:100',Rule::unique('products')->ignore($item->id)]],
 'product-modules'=>['product_id'=>'required|exists:products,id','name'=>['required','string','max:255',Rule::unique('product_modules')->where('product_id',$r->input('product_id'))->ignore($item->id)]],
 'knowledge-categories'=>['product_module_id'=>'required|exists:product_modules,id','name'=>['required','string','max:255',Rule::unique('knowledge_categories')->where('product_module_id',$r->input('product_module_id'))->ignore($item->id)]],
 'knowledge-tags'=>['name'=>['required','string','max:255',Rule::unique('knowledge_tags')->ignore($item->id)]],
 'knowledge-articles'=>['knowledge_category_id'=>'required|exists:knowledge_categories,id','title'=>'required|string|max:255','answer'=>'required|string|max:50000','status'=>'required|in:draft,published,archived','priority'=>'required|integer|min:0|max:100','version'=>'nullable|string|max:100','questions'=>'nullable|string|max:10000','keywords'=>'nullable|string|max:10000','tags'=>'nullable|array|max:100','tags.*'=>'integer|distinct|exists:knowledge_tags,id']};
 $data=$r->validate($rules);$item->fill(collect($data)->except(['questions','keywords','tags'])->all());if($resource==='knowledge-articles'&&!$item->exists)$item->user_id=$r->user()->id;$item->save();
 if($resource==='knowledge-articles'){foreach(['questions','keywords'] as $field){$lines=array_values(array_unique(array_filter(array_map('trim',preg_split('/\R/',$data[$field]??'')),fn($s)=>$s!=='')));if(count($lines)>100||collect($lines)->contains(fn($s)=>mb_strlen($s)>255))throw ValidationException::withMessages([$field=>'Máximo de 100 linhas de 255 caracteres.']);$item->$field()->delete();$item->$field()->createMany(array_map(fn($s)=>['text'=>$s],$lines));}$item->tags()->sync($data['tags']??[]);$item->revisions()->create(['user_id'=>$r->user()->id,'snapshot'=>$item->load('questions','keywords','tags')->toArray()]);app(\App\Services\Search\Bm25Indexer::class)->index($item);}
 });return redirect()->route($resource.'.index')->with('status','Registro salvo.');}
 public function destroy(Request $r,$id){$this->auth($r,'destroy');$resource=$this->resource($r);DB::transaction(function()use($r,$id,$resource){$item=($this->model($r))::lockForUpdate()->findOrFail($id);$relation=match($resource){'products'=>'modules','product-modules'=>'categories','knowledge-categories','knowledge-tags'=>'articles',default=>null};if($relation&&$item->$relation()->exists())throw ValidationException::withMessages(['registro'=>'Existem registros vinculados.']);if($resource==='knowledge-articles'){$item->status='archived';$item->save();$item->revisions()->create(['user_id'=>$r->user()->id,'snapshot'=>$item->load('questions','keywords','tags')->toArray()]);app(\App\Services\Search\Bm25Indexer::class)->remove((int)$item->id);}else $item->delete();});return redirect()->route($resource.'.index')->with('status','Operação concluída.');}
}
