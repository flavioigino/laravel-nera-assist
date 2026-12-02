@extends('layouts.app')
@section('title', $readonly ? 'Visualizar registro' : ($item ? 'Editar registro' : 'Novo registro'))
@section('content')
<form method="POST" action="{{ $readonly ? '#' : ($item ? route($resource.'.update',$item->id) : route($resource.'.store')) }}">@csrf @if($item) @method('PUT') @endif
<fieldset @disabled($readonly)><label class="form-label">Produto</label><select class="form-select mb-3" name="product_id"><option value="">Global</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id',$item->product_id??null)==$product->id)>{{ $product->name }}</option>@endforeach</select>
<label class="form-label">Termo / padrão</label><input class="form-control mb-3" name="term" required maxlength="190" value="{{ old('term',$item->term??'') }}">
<label class="form-label">Valor / destino / definição</label><textarea class="form-control mb-3" name="value" maxlength="2000" rows="4">{{ old('value',$item->value??'') }}</textarea>
<p class="text-muted">Para padrões de intenção, informe o código cadastrado em Intenções. Para sinônimos, abreviações e correções, informe o termo de destino.</p>
<label class="form-label">Ativo</label><select class="form-select mb-3" name="is_active"><option value="1" @selected(old('is_active',$item->is_active??1)==1)>Sim</option><option value="0" @selected(old('is_active',$item->is_active??1)==0)>Não</option></select></fieldset>
@if(!$readonly)<button class="btn btn-warning">Salvar</button>@endif <a class="btn btn-secondary" href="{{ route($resource.'.index') }}">Voltar</a></form>
@endsection
