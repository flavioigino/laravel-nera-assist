<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title') | nera assist</title>
<link rel="icon" href="{{ asset('public/images/nera-logo.png') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root { --disp: 'Outfit',sans-serif; --text: 'Manrope',sans-serif; --mono: 'JetBrains Mono',monospace; --bs-body-font-family: var(--text); --bs-font-monospace: var(--mono); --bs-link-color: #003d31; --bs-link-hover-color: #005747; }
h1,h2,h3,h4,h5,h6,.nera-brand {font-family:var(--disp)}
code,pre,kbd,samp {font-family:var(--mono)}
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
#sidebar {--bs-offcanvas-width:270px; width:min(270px,100vw); color:#003d31; background:#fff;}
#sidebar .nav-link, #sidebar summary, #sidebar .account-action {color:#003d31; font-size:.875rem; font-weight:600; border-radius:.5rem;}
#sidebar .nav-link:hover,#sidebar summary:hover,#sidebar .account-action:hover {background:#fff8df; color:#003d31;}
#sidebar .nav-link.active {background:#fff2bc; color:#003d31; font-weight:700;}
#sidebar summary {list-style:none; cursor:pointer;}
#sidebar summary::-webkit-details-marker {display:none;}
#sidebar details[open] summary .bi-chevron-down {transform:rotate(180deg);}
#sidebar .bi {font-size:1rem; flex-shrink:0;}
#sidebar summary .bi-chevron-down {font-size:.7rem;}
#sidebar :focus-visible,#menu-toggle:focus-visible {outline:2px solid #003d31;outline-offset:2px;}
</style>
<style>
:root {--ink:#18352e;--muted:#64736e;--line:#e2e8e5;--surface:#f6f8f7;--cream:#fff8df;--brand:#003d31;--bar:64px;--bs-body-color:var(--ink);--bs-body-font-size:.875rem;--bs-link-color-rgb:0,61,49;--bs-link-hover-color-rgb:0,87,71;}
body.bg-light{background:var(--surface)!important} .workspace-shell{min-width:0} .brand-bar,.workspace-header{height:var(--bar);flex-shrink:0} .workspace-header{padding:0 24px} .workspace-content{padding:28px clamp(16px,2.4vw,40px)}
#sidebar{--bs-offcanvas-width:280px;width:min(280px,100vw)} #sidebar nav{padding:16px 12px!important} #sidebar .nav-link,#sidebar summary,#sidebar .account-action{min-height:40px;padding:9px 12px!important;line-height:1.4;display:grid!important;grid-template-columns:20px minmax(0,1fr);gap:10px!important;align-items:center;text-align:left;white-space:normal} #sidebar summary{grid-template-columns:20px minmax(0,1fr) 12px} #sidebar .bi{width:20px;text-align:center;line-height:1.2} #sidebar summary .bi-chevron-down{width:12px} #sidebar .menu-child{margin:3px 0 3px 14px;padding-left:12px!important;grid-template-columns:18px minmax(0,1fr);font-size:.81rem} #sidebar .menu-group[open]{margin-bottom:8px!important} #sidebar .is-current>summary{background:#f2f6f4} #sidebar .nav-link.active{background:var(--cream);box-shadow:inset 2px 0 var(--brand);font-weight:700} #sidebar .menu-label{min-width:0;overflow-wrap:anywhere} #sidebar .nera-brand{font-size:1.3rem!important} #sidebar .nera-brand img{object-fit:contain} #menu-toggle{width:38px;height:38px;padding:0;display:grid;place-items:center} .account-link{display:flex;align-items:center;gap:9px;color:var(--brand);font-weight:600;min-width:0} .account-link span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap} .account-link .bi{font-size:1.25rem}
.page-heading{margin-bottom:24px}.page-heading p{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:.76rem;margin:0 0 10px}.page-heading h1{font-size:clamp(1.65rem,2.2vw,2rem);font-weight:600;letter-spacing:-.035em;margin:0} #workspace h2{font-size:1.35rem;font-weight:600;letter-spacing:-.02em} #workspace h3{font-size:1.1rem} #workspace .card{border:1px solid var(--line)!important;border-radius:12px;box-shadow:none!important} #workspace .btn{align-self:flex-start;font-weight:650;font-size:.84rem;border-radius:8px;padding:9px 14px;white-space:normal} #workspace .btn-sm{padding:5px 10px;font-size:.76rem} #workspace .btn-warning,#workspace .btn-primary{--bs-btn-bg:#003d31;--bs-btn-border-color:#003d31;--bs-btn-color:white;--bs-btn-hover-bg:#005747;--bs-btn-hover-border-color:#005747;--bs-btn-hover-color:white;--bs-btn-active-bg:#003d31;--bs-btn-active-color:white;--bs-btn-active-border-color:#003d31} #workspace .btn-secondary,#workspace .btn-outline-success,#workspace .btn-outline-secondary{--bs-btn-bg:white;--bs-btn-color:var(--brand);--bs-btn-border-color:var(--line);--bs-btn-hover-bg:var(--cream);--bs-btn-hover-color:var(--brand);--bs-btn-hover-border-color:#e9dfb7} #workspace .form-control,#workspace .form-select{border-color:#dbe4df;border-radius:8px;font-size:.875rem;min-height:40px} #workspace .form-control:focus,#workspace .form-select:focus{border-color:#527c70;box-shadow:0 0 0 3px #003d3112} #workspace label{font-weight:650;margin-bottom:6px} #workspace form.d-flex>.form-control,#workspace form.d-flex>.form-select{width:auto;flex:1 1 180px;min-width:0} #workspace form.d-flex>.btn{margin-top:0!important} #workspace .table-responsive{border:1px solid var(--line);border-radius:10px;background:white;margin-bottom:16px} #workspace .table{margin:0;--bs-table-color:var(--ink);--bs-table-hover-bg:#f7f9f8;--bs-table-border-color:var(--line);vertical-align:middle} #workspace .table th{background:#f1f5f3;font-size:.75rem;font-weight:700;white-space:nowrap} #workspace .table td,#workspace .table th{padding:12px 16px} #workspace .table tbody tr:last-child td{border-bottom:0} #workspace .table td a{font-weight:650;text-decoration:none;margin-right:8px} #workspace .table td a:hover{text-decoration:underline} #workspace .table td .mb-2{margin-bottom:0!important} #workspace .badge[data-tone=good]{background:#e6f2eb!important;color:#21583e!important} #workspace .badge[data-tone=bad]{background:#fce8ed!important;color:#98233f!important} #workspace .badge[data-tone=warn]{background:var(--cream)!important;color:#665316!important} .table-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 12px}.table-tools small{margin-left:auto;color:var(--muted)} .table-tools input{flex:1 1 180px;max-width:320px} .welcome-panel{padding:clamp(20px,3vw,36px);background:white;border:1px solid var(--line);border-radius:12px;margin-bottom:28px}.welcome-panel h2{font-size:clamp(1.5rem,2.3vw,2rem)!important;margin:10px 0}.welcome-panel p{color:var(--muted);margin:0}.welcome-kicker{font-size:.75rem;font-weight:700;color:var(--brand);display:flex;align-items:center;gap:8px}.quick-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:16px}.quick-link{display:flex;flex-direction:column;gap:12px;background:white;border:1px solid var(--line);border-radius:12px;padding:20px;color:var(--brand);text-decoration:none;min-width:0}.quick-link:hover{background:var(--cream);border-color:#e8dfbc;color:var(--brand)}.quick-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:10px;background:#eef4f1;font-size:1.2rem}.quick-link strong{font-family:var(--disp);font-size:1.1rem;font-weight:600}.quick-link small{color:var(--muted);line-height:1.5}.quick-link .bi-arrow-right{margin-top:auto;align-self:flex-end}.section-heading{margin-bottom:14px!important}
@media(max-width:767.98px){.workspace-header{padding:0 16px}.workspace-content{padding:20px 16px}.account-link span{max-width:140px}.table-tools small{width:100%;margin-left:0}.table-tools input{max-width:none} #workspace .row> .col{flex:1 1 160px}}
</style></head>
<body class="bg-light"><div class="d-flex min-vh-100"><a class="visually-hidden-focusable" href="#workspace">Ir ao conteúdo</a>
<aside class="offcanvas-md offcanvas-start flex-shrink-0 border-end" tabindex="-1" id="sidebar" aria-label="Menu principal">
<div class="d-flex flex-column sticky-md-top overflow-auto bg-white" style="height:100dvh">
<div class="brand-bar d-flex align-items-center justify-content-between px-3" style="background:#003d31">
<a class="nera-brand d-flex align-items-center gap-2 text-white text-decoration-none fs-5 fw-medium" href="{{ route('dashboard') }}"><img src="{{ asset('public/images/nera-logo.png') }}" alt="" width="36" height="36"><span>nera assist</span></a>
<button type="button" class="btn-close btn-close-white d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fechar menu"></button></div>
<nav class="p-3 flex-grow-1" aria-label="Menu principal"><a class="nav-link d-flex align-items-center gap-2 px-3 py-2 mb-2 {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}"><i class="bi bi-grid" aria-hidden="true"></i>Visão geral</a>
@php
$groupIcons = ['Atendimentos'=>'headset','Base de conhecimento'=>'book','Inteligência e NLP'=>'cpu','Laboratórios'=>'lightbulb','Aprendizado'=>'mortarboard','Produtos'=>'box-seam','Administração'=>'gear'];
$itemIcons = ['insights'=>'bar-chart','conversations'=>'chat-dots','unanswered'=>'chat-square','knowledge-articles'=>'file-earmark-text','suggestions'=>'folder','knowledge-categories'=>'folder','knowledge-tags'=>'tags','vocabulary'=>'fonts','synonyms'=>'arrow-left-right','dictionary-entries'=>'journal-text','stop-words'=>'slash-circle','abbreviations'=>'type','spelling-corrections'=>'spellcheck','intents'=>'bullseye','intent-patterns'=>'diagram-3','text-lab'=>'textarea-t','engine-lab'=>'cpu','learning'=>'mortarboard','products'=>'box','product-modules'=>'puzzle','installations'=>'hdd-stack','users'=>'people','roles'=>'person-badge','permissions'=>'shield-check'];
$groups = [
    'Atendimentos' => ['insights' => 'Indicadores', 'conversations' => 'Conversas', 'unanswered' => 'Sem resposta'],
    'Base de conhecimento' => ['knowledge-articles' => 'Conhecimentos', 'knowledge-categories' => 'Categorias', 'knowledge-tags' => 'Tags'],
    'Inteligência e NLP' => ['vocabulary' => 'Vocabulário', 'synonyms' => 'Sinônimos', 'dictionary-entries' => 'Dicionário', 'stop-words' => 'Stop words', 'abbreviations' => 'Abreviações', 'spelling-corrections' => 'Correções', 'intents' => 'Intenções', 'intent-patterns' => 'Padrões'],
    'Laboratórios' => ['text-lab' => 'Text Lab', 'engine-lab' => 'Knowledge Engine'],
    'Aprendizado' => ['learning' => 'Aprendizado', 'suggestions' => 'Sugestões'],
    'Produtos' => ['products' => 'Produtos', 'product-modules' => 'Módulos', 'installations' => 'Instalações'],
    'Administração' => ['users' => 'Usuários', 'roles' => 'Perfis', 'permissions' => 'Permissões'],
];
@endphp

@foreach($groups as $group => $menus)
@php
$visible = collect($menus)->filter(fn($label,$key) => auth()->user()->can($key.'.index'));
$active = $visible->keys()->contains(fn($key) => request()->routeIs($key, $key.'.*'));
@endphp
@if($visible->isNotEmpty())
<details class="menu-group mb-1 {{ $active ? 'is-current' : '' }}" @if($active) open @endif><summary class="d-flex align-items-center gap-2 px-3 py-2"><i class="bi bi-{{ $groupIcons[$group] }}" aria-hidden="true"></i><span class="flex-grow-1">{{ $group }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
@foreach($visible as $key => $label)
@can($key.'.index')<a class="nav-link d-flex align-items-center gap-2 menu-child {{ request()->routeIs($key, $key.'.*') ? 'active' : '' }}" @if(request()->routeIs($key, $key.'.*')) aria-current="page" @endif href="{{ route($key.'.index') }}"><i class="bi bi-{{ $itemIcons[$key] ?? 'circle' }}" aria-hidden="true"></i><span class="menu-label">{{ $label }}</span></a>@endcan
@endforeach
</details>@endif
@endforeach
</nav><div class="border-top p-3 mt-auto"><a class="nav-link d-flex align-items-center gap-2 px-3 py-2 {{ request()->routeIs('profile.*') ? 'active' : '' }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif href="{{ route('profile.index') }}"><i class="bi bi-person-circle" aria-hidden="true"></i>Meu perfil</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn account-action d-flex align-items-center gap-2 w-100 px-3 py-2 border-0"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Sair</button></form></div></div></aside>

<div class="workspace-shell flex-grow-1"><header class="workspace-header sticky-top bg-white border-bottom d-flex align-items-center gap-3"><button type="button" id="menu-toggle" class="btn btn-light border" style="color:#003d31" aria-controls="sidebar" aria-expanded="true" aria-label="Alternar menu"><i class="bi bi-list fs-5" aria-hidden="true"></i></button><span class="d-none d-sm-inline">Central administrativa</span><a class="account-link ms-auto text-decoration-none" href="{{ route('profile.index') }}"><i class="bi bi-person-circle" aria-hidden="true"></i><span>{{ auth()->user()->name }}</span></a></header>
<main class="container-fluid workspace-content" id="workspace"><div class="page-heading"><p>Área de trabalho <i class="bi bi-chevron-right" aria-hidden="true"></i> @yield('title')</p><h1>@yield('title')</h1></div>@include('components.auth-messages') @yield('content')</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="{{ asset('public/js/nera-ui.js') }}" defer></script>@stack('scripts')</body></html>