@extends('layouts.app')
@php($labels = ['products'=>'Produtos','product-modules'=>'Módulos','knowledge-categories'=>'Categorias','knowledge-tags'=>'Tags','knowledge-articles'=>'Conhecimentos'])
@section('title', $labels[$resource])
@section('content')
<form method="GET" class="d-flex flex-wrap gap-2 mb-3 mb-3"><input aria-label="Pesquisar" name="q" value="{{ $q }}" placeholder="Pesquisar" class="form-control"><button class="btn btn-secondary mt-2">Pesquisar</button></form>
@can($resource.'.create')<a class="btn btn-warning mb-3" href="{{ route($resource.'.create') }}">Novo registro</a>@endcan
<div class="table-responsive"><table class="table"><thead><tr><th>Nome / título</th><th>Status</th><th>Ações</th></tr></thead><tbody>@forelse($items as $item)<tr><td>{{ $item->title ?? $item->name }}</td><td>{{ $item->status ?? '—' }}</td><td>@can($resource.'.show')<a href="{{ route($resource.'.show',$item) }}">Visualizar</a> @endcan @can($resource.'.edit')<a href="{{ route($resource.'.edit',$item) }}">Editar</a>@endcan</td></tr>@empty<tr><td colspan="3">Nenhum registro.</td></tr>@endforelse</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection