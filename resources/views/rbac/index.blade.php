@extends('layouts.app')
@section('title', ['users'=>'Usuários','roles'=>'Perfis','permissions'=>'Permissões'][$resource])
@section('content')
<section class="card border-0 shadow-sm p-3 p-lg-4 mb-3">
<div class="d-flex flex-wrap gap-2 align-items-center mb-2"><form class="d-flex flex-wrap gap-2" method="GET"><input class="form-control" name="q" value="{{ $search }}" placeholder="Pesquisar por nome" aria-label="Pesquisar por nome"><button class="btn btn-warning">Pesquisar</button></form>
@if(auth()->user()->hasRole('Super Admin','web')) @can($resource.'.create')<a class="btn btn-warning" href="{{ route($resource.'.create') }}">Novo registro</a>@endcan @endif</div>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Nome</th><th>Detalhes</th><th>Ações</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->name }}</td><td>@if($resource==='users'){{ $item->email }} · {{ $item->is_active?'Ativo':'Inativo' }}@elseif($resource==='roles'){{ $item->permissions()->count() }} permissões @else {{ $item->guard_name }} @endif</td><td><div class="d-flex flex-wrap gap-2 align-items-center mb-2">
@can($resource.'.show')<a href="{{ route($resource.'.show',$item->id) }}">Visualizar</a>@endcan
@php($protected = $resource==='users' ? $item->hasRole('Super Admin','web') : ($resource==='roles' ? $item->name==='Super Admin' : in_array($item->name, array_merge(...array_map(fn($r)=>array_map(fn($a)=>$r.'.'.$a,['index','create','store','show','edit','update','destroy']),['users','roles','permissions'])))))
@if(!$protected && auth()->user()->hasRole('Super Admin','web')) @can($resource.'.edit')<a href="{{ route($resource.'.edit',$item->id) }}">Editar</a>@endcan @can($resource.'.destroy')<form method="POST" action="{{ route($resource.'.destroy',$item->id) }}" onsubmit="return confirm('Excluir este registro?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Excluir</button></form>@endcan @endif
</div></td></tr>@empty<tr><td colspan="3">Nenhum registro encontrado.</td></tr>@endforelse
</tbody></table></div><div class="d-flex flex-wrap gap-3 align-items-center mt-3">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Anterior</a>@endif Página {{ $items->currentPage() }} de {{ $items->lastPage() }} @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Próxima</a>@endif</div></section>
@endsection
