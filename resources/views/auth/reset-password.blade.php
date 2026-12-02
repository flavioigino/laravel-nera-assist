@extends('layouts.auth')
@section('title','Redefinir senha')
@section('content')
<form method="POST" action="{{ url('/reset-password') }}">@csrf <input type="hidden" name="token" value="{{ $request->route('token') }}"><label for="email" class="form-label">E-mail</label><input class="form-control mb-3" id="email" name="email" type="email" required value="{{ old('email', $request->email) }}"><label for="password" class="form-label">Nova senha</label><input class="form-control mb-3" id="password" name="password" type="password" required autocomplete="new-password"><label for="password_confirmation" class="form-label">Confirme a senha</label><input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"><button class="btn btn-warning">Redefinir senha</button></form>
@endsection
