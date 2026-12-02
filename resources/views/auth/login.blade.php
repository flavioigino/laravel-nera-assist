@extends('layouts.auth')
@section('title','Acesse sua conta')
@section('content')
<form method="POST" action="{{ url('/login') }}">@csrf <label for="email" class="form-label">E-mail</label><input class="form-control mb-3" id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"><label for="password" class="form-label">Senha</label><input class="form-control mb-3" id="password" name="password" type="password" required autocomplete="current-password"><label class="mb-3"><input type="checkbox" name="remember" value="1"> Manter conectado</label><br><button class="btn btn-warning">Entrar</button></form><p><a href="{{ route('password.request') }}">Esqueci minha senha</a></p>
@endsection
