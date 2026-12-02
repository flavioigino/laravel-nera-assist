@extends('layouts.app')
@section('title','Instalações')
@section('content')
@can('installations.store')
<form method="POST" action="{{ route('installations.store') }}" class="mb-4">@csrf
<label>Nome <input class="form-control" name="name" required maxlength="255"></label>
<label>Produto <select class="form-select" name="product_id" required>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
<button class="btn btn-warning">Criar credencial</button></form>
@endcan
<div class="table-responsive"><table class="table"><thead><tr><th>Instalação</th><th>Produto</th><th>Status</th><th>Ações</th></tr></thead><tbody>@foreach($installations as $i)<tr><td>{{ $i->name }}</td><td>{{ $i->product }}</td><td>{{ $i->is_active?'Ativa':'Inativa' }}</td><td>@can('installations.update')<form method="POST" action="{{ route('installations.rotate',$i->id) }}" class="d-inline" onsubmit="return confirm('Invalidar a credencial atual?')">@csrf<button class="btn btn-outline-success">Rotacionar token</button></form><form method="POST" action="{{ route('installations.status',$i->id) }}" class="d-inline">@csrf<input type="hidden" name="is_active" value="{{ $i->is_active?0:1 }}"><button class="btn btn-outline-secondary">{{ $i->is_active?'Desativar':'Ativar' }}</button></form>@endcan</td></tr>@endforeach</tbody></table></div>{{ $installations->links() }}
@endsection
