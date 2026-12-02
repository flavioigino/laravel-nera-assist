@extends('layouts.app')
@section('title','Nova credencial')
@section('content')
<p>Copie agora. O token não será exibido novamente. Armazene exclusivamente no backend da aplicação cliente.</p><textarea readonly class="form-control" rows="2">{{ $token }}</textarea><a href="{{ route('installations.index') }}">Voltar</a>
@endsection
