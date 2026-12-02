@extends('layouts.app')
@section('title', ucfirst(str_replace('-', ' ', $resource)))
@section('content')
<form class="d-flex flex-wrap gap-2 mb-3 mb-3" method="GET"><input class="form-control" aria-label="Pesquisar termo" name="q" value="{{ $q }}" placeholder="Pesquisar termo"><button class="btn btn-warning">Buscar</button></form>
@can($resource.'.create')<a class="btn btn-warning mb-3" href="{{ route($resource.'.create') }}">Novo registro</a>@endcan
<div class="table-responsive"><table class="table"><thead><tr><th>Termo</th><th>Valor</th><th>Produto</th><th>Ativo</th><th>Ações</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->term }}</td><td>{{ Str::limit($item->value ?? '',80) }}</td><td>{{ $products[$item->product_id] ?? 'Global' }}</td><td>{{ $item->is_active ? 'Sim' : 'Não' }}</td><td>
@can($resource.'.show')<a href="{{ route($resource.'.show',$item->id) }}">Ver</a> @endcan
@can($resource.'.edit')<a href="{{ route($resource.'.edit',$item->id) }}">Editar</a> @endcan
@can($resource.'.destroy')<form class="d-inline" method="POST" action="{{ route($resource.'.destroy',$item->id) }}" onsubmit="return confirm('Excluir registro?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Excluir</button></form>@endcan
</td></tr>@empty<tr><td colspan="5">Nenhum registro.</td></tr>@endforelse</tbody></table></div>{{ $items->links() }}
@endsection
