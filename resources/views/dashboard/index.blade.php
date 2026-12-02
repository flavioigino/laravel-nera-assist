@extends('layouts.app')
@section('title','Visão geral')
@section('content')
<section class="welcome-panel"><div class="welcome-kicker"><i class="bi bi-grid" aria-hidden="true"></i> Central administrativa</div><h2>Bem-vindo, {{ auth()->user()->name }}</h2><p>Gerencie a base de conhecimento e acompanhe os atendimentos.</p></section>
<h2 class="section-heading">Acesso rápido</h2>
<div class="quick-grid">
@can('insights.index')<a class="quick-link" href="{{ route('insights.index') }}"><span class="quick-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span><strong>Indicadores</strong><small>Acompanhe os resultados dos atendimentos.</small><i class="bi bi-arrow-right" aria-hidden="true"></i></a>@endcan
@can('conversations.index')<a class="quick-link" href="{{ route('conversations.index') }}"><span class="quick-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span><strong>Histórico</strong><small>Consulte as conversas registradas.</small><i class="bi bi-arrow-right" aria-hidden="true"></i></a>@endcan
<a class="quick-link" href="{{ route('profile.index') }}"><span class="quick-icon"><i class="bi bi-person-circle" aria-hidden="true"></i></span><strong>Meu perfil</strong><small>Gerencie os dados da sua conta.</small><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div>
@endsection
