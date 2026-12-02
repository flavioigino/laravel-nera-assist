@extends('layouts.auth')
@section('title','Verifique seu e-mail')
@section('content')
<p>Confirme seu endereço pelo link enviado ao seu e-mail.</p><form method="POST" action="{{ url('/email/verification-notification') }}">@csrf <button class="btn btn-warning">Reenviar link</button></form><form method="POST" action="{{ url('/logout') }}">@csrf <button class="btn btn-warning">Sair</button></form>
@endsection
