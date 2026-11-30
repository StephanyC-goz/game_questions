@extends('layouts.app')
@section('title',$quiz->title.' | Cojud')
@section('body-class','discover-page')
@section('content')
<a class="text-link" href="{{ route('discover') }}">← Volver a Descubrir</a>
<div class="discover-detail">
@include('discover.card',['quiz'=>$quiz])
<div class="form-card"><h1>{{ $quiz->title }}</h1><p>{{ $quiz->description ?: 'Sin descripción.' }}</p><p><strong>Público:</strong> {{ \App\Models\Quiz::AUDIENCES[$quiz->audience] ?? 'Todo público' }}</p><p><strong>Etiquetas:</strong> {{ $quiz->tags ?: 'Sin etiquetas' }}</p><h2>Temas de las preguntas</h2><div class="discover-topic-list">@foreach($topics as $topic)<span>{{ $topic }}</span>@endforeach</div><p class="muted">El tiempo mostrado es orientativo, calculado con el límite predeterminado de cada pregunta.</p></div>
</div>
<section class="discover-section form-card"><h2>Valoraciones de la comunidad</h2>
@php $reviews=\Illuminate\Support\Facades\DB::table('quiz_reviews')->where('quiz_id',$quiz->id); $avg=(clone $reviews)->avg('rating'); $count=(clone $reviews)->count(); @endphp
<p>{{ $count ? number_format($avg,1).' / 5 · '.$count.' valoraciones' : 'Todavía no hay valoraciones.' }}</p>
@auth
<form method="POST" action="{{ route('community.review',$quiz) }}">@csrf<label>Tu valoración<select name="rating">@for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }} / 5</option>@endfor</select></label><button class="btn btn-primary">Guardar valoración</button></form>
<details><summary>Reportar contenido incorrecto o inapropiado</summary><form method="POST" action="{{ route('community.report',$quiz) }}">@csrf<label>Motivo<textarea name="reason" required minlength="5" maxlength="500"></textarea></label><button class="btn btn-outline">Enviar reporte</button></form></details>
@else <a href="{{ route('login') }}">Inicia sesión para valorar o reportar.</a> @endauth
</section>
@endsection
