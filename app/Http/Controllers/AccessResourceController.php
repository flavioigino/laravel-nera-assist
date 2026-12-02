<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\{Rule,ValidationException};
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\{Role,Permission};
abstract class AccessResourceController extends Controller {
 protected string $resource;
 protected function model(): string { return match($this->resource){'users'=>User::class,'roles'=>Role::class,'permissions'=>Permission::class}; }
 protected function query(){ $q=($this->model())::query(); return $this->resource==='users'?$q:$q->where('guard_name','web'); }
 protected function authorizeAction(Request $r,string $action): void {
  Gate::authorize($this->resource.'.'.$action);
  if (!in_array($action,['index','show'],true)) abort_unless($r->user()->hasRole('Super Admin','web'),403);
 }
 protected function find($id){ return $this->query()->findOrFail($id); }
 protected function protectedRecord($item): bool {
  return match($this->resource){'users'=>$item->hasRole('Super Admin','web'),'roles'=>$item->name==='Super Admin','permissions'=>in_array($item->name,$this->core(),true)};
 }
 protected function core(): array { $out=[]; foreach(['users', 'roles', 'permissions', 'products', 'product-modules', 'knowledge-categories', 'knowledge-tags', 'knowledge-articles'] as $r) foreach(['index','create','store','show','edit','update','destroy'] as $a) $out[]="$r.$a"; return $out; }
 public function index(Request $r){ $this->authorizeAction($r,'index'); $search=$r->validate(['q'=>'nullable|string|max:100'])['q']??''; $items=$this->query()->when($search!=='',fn($q)=>$q->where('name','like','%'.$search.'%'))->orderBy('name')->paginate(15)->withQueryString(); return view('rbac.index',['items'=>$items,'resource'=>$this->resource,'search'=>$search]); }
 public function show(Request $r,$id){ $this->authorizeAction($r,'show'); return view('rbac.show',['item'=>$this->find($id),'resource'=>$this->resource]); }
 public function create(Request $r){ $this->authorizeAction($r,'create'); return $this->form(null); }
 public function edit(Request $r,$id){ $this->authorizeAction($r,'edit'); $item=$this->find($id); abort_if($this->protectedRecord($item),403); return $this->form($item); }
 protected function form($item){ return view('rbac.form',['item'=>$item,'resource'=>$this->resource,'roles'=>Role::where('guard_name','web')->where('name','!=','Super Admin')->orderBy('name')->get(),'permissions'=>Permission::where('guard_name','web')->orderBy('name')->get()]); }
 public function store(Request $r){ $this->authorizeAction($r,'store'); return $this->save($r,null); }
 public function update(Request $r,$id){ $this->authorizeAction($r,'update'); return $this->save($r,$id); }
 protected function save(Request $r,$id){
  DB::transaction(function() use($r,$id){
   $model=$this->model(); $item=$id===null?new $model:$this->query()->lockForUpdate()->findOrFail($id);
   abort_if($id!==null && $this->protectedRecord($item),403);
   if($this->resource==='users'){
    $data=$r->validate(['name'=>'required|string|max:255','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($item->id)],'password'=>[$id===null?'required':'nullable','confirmed',Password::min(12)],'is_active'=>'required|boolean','roles'=>'nullable|array','roles.*'=>['integer','distinct',Rule::exists('roles','id')->where(fn($q)=>$q->where('guard_name','web')->where('name','!=','Super Admin'))]]);
    $changed=$item->exists && $item->email!==$data['email']; $item->fill(collect($data)->only(['name','email','is_active'])->all()); if(!empty($data['password'])) $item->password=$data['password']; if($changed) $item->email_verified_at=null; $item->save(); $item->syncRoles(Role::where('guard_name','web')->whereIn('id',$data['roles']??[])->get());
   } else {
    $rules=['required','string','max:125',Rule::unique($this->resource,'name')->where('guard_name','web')->ignore($item->id)];
    if($this->resource==='permissions') $rules[]='regex:/^[a-z][a-z0-9_-]*\.[a-z][a-z0-9_-]*$/'; else $rules[]=Rule::notIn(['Super Admin']);
    $data=$r->validate(['name'=>$rules,'permissions'=>'nullable|array','permissions.*'=>['integer','distinct',Rule::exists('permissions','id')->where('guard_name','web')]]);
    $item->name=$data['name']; $item->guard_name='web'; $item->save();
    if($this->resource==='roles') $item->syncPermissions(Permission::where('guard_name','web')->whereIn('id',$data['permissions']??[])->get());
    else Role::findByName('Super Admin','web')->givePermissionTo($item);
   }
  });
  return redirect()->route($this->resource.'.index')->with('status','Registro salvo.');
 }
 public function destroy(Request $r,$id){ $this->authorizeAction($r,'destroy'); DB::transaction(function()use($id){$item=$this->query()->lockForUpdate()->findOrFail($id); abort_if($this->protectedRecord($item),403); if($this->resource==='roles' && $item->users()->exists()) throw ValidationException::withMessages(['role'=>'Remova os usuários deste perfil antes de excluí-lo.']); $item->delete();}); return redirect()->route($this->resource.'.index')->with('status','Registro excluído.'); }
}
