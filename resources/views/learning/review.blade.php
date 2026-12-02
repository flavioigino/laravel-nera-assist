@extends('layouts.app')
@section('title','Revisão de aprendizado')
@section('content')
<section class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><a href="{{ route('learning.suggestions') }}">Voltar</a><h2>Revisão #{{ $s->id }}</h2><p>{{ $s->type }} / {{ $s->status }} — Produto {{ $s->product_id }}, módulo {{ $s->module_id ?? 'todos' }}, versão {{ $s->version ?? 'geral' }}</p><p>{{ $s->payload }}</p>
@if($article)<h3>{{ $article->title }}</h3><p>{{ $article->answer }}</p>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
@if(in_array($s->status,['pending','applied']))<form method="POST" action="{{ route('learning.decide',$s->id) }}">@csrf<input type="hidden" name="etag" value="{{ $etag }}">
@if($s->status==='pending')
@if(in_array($s->type,['alternative','gap']))<label class="form-label">Texto revisado (não inclua dados pessoais)</label><input class="form-control" name="text" maxlength="255" value="{{ old('text',json_decode($s->payload,true)['variants'][0] ?? '') }}">@endif
@if($s->type==='gap')<label>Categoria do rascunho</label><select class="form-select" name="category_id"><option value="">Selecione</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@endif
@if(in_array($s->type,['synonym','review']))<p>A aprovação registra revisão humana; não altera regras nem respostas.</p>@endif
@endif
<label>Observação (sem dados pessoais)</label><textarea class="form-control" name="note" maxlength="500"></textarea>
@if($s->status==='pending')<button class="btn btn-warning mt-2" name="action" value="approve">Aprovar</button> <button class="btn btn-outline-danger mt-2" name="action" value="reject">Rejeitar</button>@else @can('learning.rollback')<button class="btn btn-warning mt-2" name="action" value="revert">Reverter</button>@endcan @endif</form>@endif
<h3 class="mt-4">Histórico</h3>@foreach($events as $event)<p>{{ $event->created_at }} — {{ $event->action }} — Usuário {{ $event->user_id }}<br>{{ $event->snapshot }}</p>@endforeach</section>
@endsection
