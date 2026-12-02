@extends('layouts.app')
@php($labels = ['products'=>'Produtos','product-modules'=>'Módulos','knowledge-categories'=>'Categorias','knowledge-tags'=>'Tags','knowledge-articles'=>'Conhecimentos'])
@section('title', $labels[$resource])
@section('content')
<h2>{{ $item->title ?? $item->name }}</h2>
@if($resource==='products')<p>Identificador: {{ $item->slug }}</p>@endif
@if($resource==='product-modules')<p>Produto: {{ $item->product->name }}</p>@endif
@if($resource==='knowledge-categories')<p>Módulo: {{ $item->module->name }}</p>@endif
@if($resource==='knowledge-articles')<p>{{ $item->category->module->product->name }} / {{ $item->category->module->name }} / {{ $item->category->name }}</p><p>Status: {{ $item->status }} | Prioridade: {{ $item->priority }} | Versão: {{ $item->version }}</p><div style="white-space:pre-wrap">{{ $item->answer }}</div><h3>Perguntas</h3>@foreach($item->questions as $q)<p>{{ $q->text }}</p>@endforeach<h3>Palavras-chave</h3><p>{{ $item->keywords->pluck('text')->implode(', ') }}</p><h3>Tags</h3><p>{{ $item->tags->pluck('name')->implode(', ') }}</p><h3>Revisões recentes</h3>@foreach($item->revisions()->latest('id')->limit(20)->get() as $revision)<details><summary>{{ $revision->created_at }} — revisão {{ $revision->id }}</summary><pre style="white-space:pre-wrap">{{ json_encode($revision->snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details>@endforeach @endif
@can($resource.'.edit')<a class="btn btn-warning" href="{{ route($resource.'.edit',$item) }}">Editar</a>@endcan
@can($resource.'.destroy')<form method="POST" action="{{ route($resource.'.destroy',$item) }}" class="mt-3" onsubmit="return confirm('Confirmar operação?')">@csrf @method('DELETE')<button class="btn btn-danger">{{ $resource==='knowledge-articles'?'Arquivar':'Excluir' }}</button></form>@endcan
<a href="{{ route($resource.'.index') }}">Voltar</a>
@endsection