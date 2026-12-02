@extends('layouts.app')
@section('title', ($item?'Editar':'Criar').' · '.['users'=>'Usuário','roles'=>'Perfil','permissions'=>'Permissão'][$resource])
@section('content')
<section class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><form method="POST" action="{{ $item?route($resource.'.update',$item->id):route($resource.'.store') }}">@csrf @if($item) @method('PUT') @endif
<label for="name">Nome</label><input class="form-control" id="name" name="name" required maxlength="{{ $resource==='users'?255:125 }}" value="{{ old('name',$item?->name) }}">
@if($resource==='users')
<label for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" required value="{{ old('email',$item?->email) }}">
<label for="password">Senha {{ $item?'(deixe vazia para manter)':'' }}</label><input class="form-control" id="password" type="password" name="password" autocomplete="new-password" minlength="12" @required(!$item)>
<label for="password_confirmation">Confirmar senha</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" @required(!$item)>
<input type="hidden" name="is_active" value="0"><label class="d-flex gap-2 align-items-center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$item?->is_active??true))> Conta ativa</label>
<h2>Perfis</h2><input type="hidden" name="roles_present" value="1"><div class="row row-cols-1 row-cols-md-3 g-3">@foreach($roles as $role)<label class="d-flex gap-2 align-items-center"><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id,old('roles',old('roles_present')?[]:($item?->roles->pluck('id')->all()??[]))))>{{ $role->name }}</label>@endforeach</div>
@elseif($resource==='roles')
<h2>Matriz de permissões</h2><p class="text-secondary">Selecione as ações por recurso. Alterações administrativas são reservadas ao Super Admin nesta versão.</p><input type="hidden" name="permissions_present" value="1"><div class="row row-cols-1 row-cols-md-3 g-3">
@foreach($permissions->groupBy(fn($permission)=>explode('.',$permission->name)[0]) as $group=>$entries)<fieldset class="border rounded p-3"><legend>{{ $group }}</legend><label class="d-flex gap-2 align-items-center"><input type="checkbox" data-group-toggle> Marcar grupo</label>@foreach($entries as $permission)<label class="d-flex gap-2 align-items-center"><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id,old('permissions',old('permissions_present')?[]:($item?->permissions->pluck('id')->all()??[]))))>{{ $permission->name }}</label>@endforeach</fieldset>@endforeach</div>
@else<p class="text-secondary">Formato: recurso.acao, por exemplo knowledge.index. Criar uma permissão não cria uma rota automaticamente.</p>@endif
<div class="d-flex flex-wrap gap-2 align-items-center mb-2"><button>Salvar</button><a href="{{ route($resource.'.index') }}">Cancelar</a></div></form></section>
<script>document.querySelectorAll('[data-group-toggle]').forEach(toggle=>{const boxes=[...toggle.closest('fieldset').querySelectorAll('input[name="permissions[]"]')];const sync=()=>{toggle.checked=boxes.every(b=>b.checked);toggle.indeterminate=!toggle.checked&&boxes.some(b=>b.checked)};toggle.addEventListener('change',()=>boxes.forEach(b=>b.checked=toggle.checked));boxes.forEach(b=>b.addEventListener('change',sync));sync()});</script>
@endsection
