@extends('layouts.auth')
@section('title','Verificação em duas etapas')
@section('content')
<form method="POST" action="{{ url('/two-factor-challenge') }}">@csrf <label for="code" class="form-label">Código do autenticador</label><input class="form-control mb-3" id="code" name="code" type="text" required inputmode="numeric" autocomplete="one-time-code"><button class="btn btn-warning">Verificar</button></form><hr><p>Ou utilize um código de recuperação.</p><form method="POST" action="{{ url('/two-factor-challenge') }}">@csrf <label for="recovery_code" class="form-label">Código de recuperação</label><input class="form-control mb-3" id="recovery_code" name="recovery_code" type="text" required autocomplete="off"><button class="btn btn-warning">Recuperar acesso</button></form>
@endsection
