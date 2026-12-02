@extends('layouts.app')
@php($labels = ['products'=>'Produtos','product-modules'=>'Módulos','knowledge-categories'=>'Categorias','knowledge-tags'=>'Tags','knowledge-articles'=>'Conhecimentos'])
@section('title', $labels[$resource])
@section('content')
<form method="POST" action="{{ $item ? route($resource.'.update',$item) : route($resource.'.store') }}">@csrf @if($item) @method('PUT') @endif
@if($resource==='knowledge-articles')
<label>Categoria</label><select required name="knowledge_category_id" class="form-select mb-3"><option value="">Selecione</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('knowledge_category_id',$item?->knowledge_category_id)==$c->id)>{{ $c->module->product->name }} / {{ $c->module->name }} / {{ $c->name }}</option>@endforeach</select>
<label>Título</label><input required name="title" class="form-control mb-3" value="{{ old('title',$item?->title) }}">
<label>Resposta (texto simples)</label><textarea required name="answer" rows="8" class="form-control mb-3">{{ old('answer',$item?->answer) }}</textarea>
@foreach(['questions'=>'Perguntas alternativas','keywords'=>'Palavras-chave'] as $field=>$label)<label>{{ $label }} (uma por linha)</label><textarea name="{{ $field }}" rows="4" class="form-control mb-3">{{ old($field,$item ? $item->$field->pluck('text')->implode("\n") : '') }}</textarea>@endforeach
<label>Tags</label><input type="hidden" name="tags_present" value="1"><div class="mb-3">@foreach($tags as $tag)<label class="me-3"><input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id,old('tags',old('tags_present')?[]:($item?->tags->pluck('id')->all()??[]))))> {{ $tag->name }}</label>@endforeach</div>
<label>Status</label><select name="status" class="form-select mb-3">@foreach(['draft'=>'Rascunho','published'=>'Publicado','archived'=>'Arquivado'] as $value=>$label)<option value="{{ $value }}" @selected(old('status',$item?->status??'draft')===$value)>{{ $label }}</option>@endforeach</select>
<label>Prioridade (0–100)</label><input class="form-control" type="number" min="0" max="100" name="priority" value="{{ old('priority',$item?->priority??0) }}" class="form-control mb-3">
<label>Versão do produto (informativa)</label><input class="form-control" name="version" value="{{ old('version',$item?->version) }}" class="form-control mb-3">
@else
<label>Nome</label><input class="form-control" required name="name" value="{{ old('name',$item?->name) }}" class="form-control mb-3">
@if($resource==='products')<label>Identificador (slug)</label><input class="form-control" required name="slug" value="{{ old('slug',$item?->slug) }}" class="form-control mb-3">@endif
@if($resource==='product-modules')<label>Produto</label><select required name="product_id" class="form-select mb-3"><option value="">Selecione</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id',$item?->product_id)==$product->id)>{{ $product->name }}</option>@endforeach</select>@endif
@if($resource==='knowledge-categories')<label>Módulo</label><select required name="product_module_id" class="form-select mb-3"><option value="">Selecione</option>@foreach($modules as $module)<option value="{{ $module->id }}" @selected(old('product_module_id',$item?->product_module_id)==$module->id)>{{ $module->product->name }} / {{ $module->name }}</option>@endforeach</select>@endif
@endif
<button class="btn btn-warning">Salvar</button> <a href="{{ route($resource.'.index') }}">Voltar</a></form>
@endsection