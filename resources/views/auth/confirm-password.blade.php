@extends('layouts.auth')
@section('title','Confirme sua senha')
@section('content')
<form method="POST" action="{{ url('/user/confirm-password') }}">@csrf <label for="password" class="form-label">Senha</label><input class="form-control mb-3" id="password" name="password" type="password" required autocomplete="current-password"><button class="btn btn-warning">Confirmar</button></form>
@endsection
