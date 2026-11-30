@extends('layouts.app')
@section('title','Explora Cojud')
@section('body-class','workspace-page')
@section('content')
@php
$sections = [
    'discover'=>['Descubrir','Encuentra tu próxima partida','Explora los cuestionarios disponibles y elige cómo jugar.','✦'],
    'learn'=>['Aprender','Aprende a tu ritmo','Practica sin anfitrión y revisa tus respuestas al instante.','◈'],
    'present'=>['Presentar','Haz que todos participen','Elige un cuestionario para dirigir una partida en vivo.','▶'],
    'make'=>['Crear','Convierte tus ideas en un juego','Prepara tus propias preguntas y compártelas en una sala.','＋'],
];
@endphp
<nav class="workspace-tabs" aria-label="Secciones de Cojud">
@foreach($sections as $key=>$info)
<a href="{{ route('workspace', $key) }}" @if($section===$key) aria-current="page" @endif><span aria-hidden="true">{{ $info[3] }}</span> {{ $info[0] }}</a>
@endforeach
</nav>
<section class="workspace-banner">
<div><span class="workspace-kicker">COJUD · {{ mb_strtoupper($sections[$section][0]) }}</span><h1>{{ $sections[$section][1] }}</h1><p>{{ $sections[$section][2] }}</p></div>
<span class="workspace-banner-icon" aria-hidden="true">{{ $sections[$section][3] }}</span>
</section>
@if($section==='make')
<div class="workspace-grid">
<article class="workspace-quiz"><div class="workspace-cover">＋</div><div class="workspace-quiz-body"><h2>Nuevo cuestionario</h2><p>Crea preguntas, alternativas y respuestas correctas.</p><a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a></div></article>
<article class="workspace-quiz"><div class="workspace-cover">▤</div><div class="workspace-quiz-body"><h2>Mi biblioteca</h2><p>Administra, edita y publica tus cuestionarios.</p><a class="btn btn-outline" href="{{ route('quizzes.index') }}">Ver biblioteca</a></div></article>
</div>
@else
<form class="workspace-search" method="GET" action="{{ route('workspace',$section) }}">
<label for="quiz-search">Buscar cuestionarios</label><div><input id="quiz-search" name="q" maxlength="100" value="{{ $search }}" placeholder="Ej. Sistemas Operativos"><button class="btn btn-primary">Buscar</button></div>
@if($search!=='')<a class="text-link" href="{{ route('workspace',$section) }}">Limpiar búsqueda</a>@endif
</form>
<div class="section-heading"><h2>{{ $search!=='' ? 'Resultados de búsqueda' : 'Cuestionarios disponibles' }}</h2><span class="muted">{{ $quizzes->total() }} resultados</span></div>
<div class="workspace-grid">
@forelse($quizzes as $quiz)
<article class="workspace-quiz">
<div class="workspace-cover"><span aria-hidden="true">✦</span><span class="workspace-cover-count">{{ $quiz->questions_count }} preguntas</span></div>
<div class="workspace-quiz-body">
<h2>{{ $quiz->title }}</h2><p>{{ \Illuminate\Support\Str::limit($quiz->description ?: 'Pon a prueba tus conocimientos.', 120) }}</p>
<div class="workspace-card-actions">
@if($section!=='present')<a class="btn btn-primary" href="{{ route('workspace.practice',$quiz) }}">Practicar</a>@endif
@if($section!=='learn')<a class="btn btn-outline" href="{{ route('rooms.create',['quiz_id'=>$quiz->id]) }}">Presentar en vivo</a>@endif
</div>
</div></article>
@empty
<div class="empty-state"><h3>No encontramos cuestionarios</h3><p>Prueba otra búsqueda o publica un cuestionario desde Crear.</p><a class="btn btn-primary" href="{{ route('workspace','make') }}">Crear</a></div>
@endforelse
</div>
{{ $quizzes->links() }}
@endif
@endsection
