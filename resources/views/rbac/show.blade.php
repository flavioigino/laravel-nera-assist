@extends('layouts.app')
@section('title','Detalhes · '.$item->name)
@section('content')
<section class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><h2>{{ $item->name }}</h2>@if($resource==='users')<p>{{ $item->email }}</p><p>{{ $item->is_active?'Ativo':'Inativo' }}</p><h2>Perfis</h2><ul>@foreach($item->roles as $role)<li>{{ $role->name }}</li>@endforeach</ul>@elseif($resource==='roles')<h2>Permissões</h2><ul>@foreach($item->permissions as $permission)<li>{{ $permission->name }}</li>@endforeach</ul>@else<p>Guard: {{ $item->guard_name }}</p>@endif<a href="{{ route($resource.'.index') }}">Voltar</a></section>
@endsection
