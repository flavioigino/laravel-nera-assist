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
</head><body class="container-fluid p-0"><div class="row g-0 min-vh-100"><aside class="col-md-6 d-flex flex-column justify-content-between p-4 p-lg-5 text-white" style="background:#003d31"><a class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold" href="{{ route('login') }}"><img src="{{ asset('public/images/nera-logo.png') }}" alt="" width="44" height="44"><span>NERA <b>ASSIST</b></span></a><div class="my-5 d-none d-md-block"><p class="small fw-bold text-uppercase">CENTRAL DE CONHECIMENTO</p><h2>Conhecimento que conecta.</h2><p>Gerencie informações e acompanhe seus atendimentos em um único lugar.</p></div><small>nera assist · Acesso seguro</small></aside><main class="col-md-6 d-flex align-items-center justify-content-center p-4 p-lg-5"><div class="w-100" style="max-width:440px"><p class="small fw-bold text-uppercase">SUA CONTA</p><h1>@yield('title')</h1>@include('components.auth-messages') @yield('content')</div></main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>