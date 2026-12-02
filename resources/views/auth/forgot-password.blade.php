@extends('layouts.auth')
@section('title','Recuperar senha')
@section('content')
<form method="POST" action="{{ url('/forgot-password') }}">@csrf <label for="email" class="form-label">E-mail</label><input class="form-control mb-3" id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"><button class="btn btn-warning">Enviar link</button></form><a href="{{ route('login') }}">Voltar ao login</a>
@endsection
