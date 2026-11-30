<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#007EA7"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cojud')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('cojud-icon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="@yield('body-class', '')"><div class="app-shell">
<a class="skip-link" href="#main-content">Saltar al contenido</a><header class="topbar">
<a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('cojud-icon.svg') }}" alt="" width="40" height="40"><span>Co<span class="brand-accent">jud</span></span></a>
<nav class="main-nav" aria-label="Navegación principal"><a class="nav-discover" href="{{ route('discover') }}" @if(request()->routeIs('discover*')) aria-current="page" @endif><x-cojud-icon name="compass"/> Descubrir</a><a class="nav-learn" href="{{ route('study') }}" @if(request()->routeIs('study*')) aria-current="page" @endif><x-cojud-icon name="book"/> Estudiar</a><a class="nav-present" href="{{ route('present') }}" @if(request()->routeIs('present*')) aria-current="page" @endif><x-cojud-icon name="screen"/> Presentar</a><a class="nav-create" href="{{ route('make') }}" @if(request()->routeIs('make*')) aria-current="page" @endif><x-cojud-icon name="create"/> Crear</a><a class="nav-join" href="{{ route('home') }}" @if(request()->routeIs('home') || request()->routeIs('rooms.join*')) aria-current="page" @endif><x-cojud-icon name="game"/> Unirse</a>@auth<a href="{{ route('student.classes') }}"><x-cojud-icon name="school"/> Aulas</a><a href="{{ route('student.rewards') }}"><x-cojud-icon name="trophy"/> Premios</a>@endauth</nav>
@if((request()->routeIs('discover*') || request()->routeIs('study*') || request()->routeIs('present*')) && !request()->routeIs('discover.favorite'))
<form class="discover-global-search" method="GET" action="{{ route('discover') }}"><input name="q" aria-label="Buscar contenido público" placeholder="Buscar contenido público" maxlength="100" value="{{ request('q') }}"><button type="submit" aria-label="Buscar"><x-cojud-icon name="search"/></button></form>
@endif
<div class="nav-actions"><button type="button" id="theme-toggle" class="btn btn-ghost btn-sm" aria-label="Alternar modo claro y oscuro">☾</button>@auth
<a class="user-chip" href="{{ route('profile') }}"><x-cojud-avatar :avatar="\Illuminate\Support\Facades\DB::table('cojud_profiles')->where('user_id',auth()->id())->value('avatar') ?? '🎮'" label="Mi avatar"/><span>{{ auth()->user()->name }}</span>@if((auth()->user()->role ?? '')==='admin')<span class="admin-tag">ADMIN</span>@endif</a>
@if(auth()->user()->role==='admin')<a class="btn btn-ghost btn-sm" href="{{ route('community.admin') }}">Administración</a>@endif
<form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">Salir</button></form>
@else<a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Ingresar</a><a class="btn btn-primary btn-sm" href="{{ route('register') }}">Crear cuenta</a>@endauth</div>
</header>
@if(session('success'))<div class="flash flash-success">✓ {{ session('success') }}</div>@endif
@if($errors->any())<div class="flash flash-error"><strong>Revisa estos datos:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<main class="page-content" id="main-content">@yield('content')</main>
<footer class="site-footer"><span>✦ Cojud</span><span>Aprender también puede ser una competencia divertida.</span></footer>
</div><script>(()=>{const b=document.getElementById('theme-toggle');function apply(t){document.documentElement.dataset.theme=t;b.textContent=t==='dark'?'☀':'☾';b.title=t==='dark'?'Modo claro':'Modo oscuro';b.setAttribute('aria-pressed',String(t==='dark'));}let t='light';try{t=localStorage.getItem('cojud.theme')||'light';}catch(_){}apply(t);b.onclick=()=>{t=t==='dark'?'light':'dark';apply(t);try{localStorage.setItem('cojud.theme',t);}catch(_){}};})();</script></body></html>
