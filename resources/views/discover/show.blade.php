@extends('layouts.app')
@section('title',$quiz->title.' | Cojud')
@section('body-class','discover-page')
@section('content')
<a class="text-link" href="{{ route('discover') }}">← Volver a Descubrir</a>
<div class="discover-detail">
@include('discover.card',['quiz'=>$quiz])
<div class="form-card"><h1>{{ $quiz->title }}</h1><p>{{ $quiz->description ?: 'Sin descripción.' }}</p><p><strong>Público:</strong> {{ \App\Models\Quiz::AUDIENCES[$quiz->audience] ?? 'Todo público' }}</p><p><strong>Etiquetas:</strong> {{ $quiz->tags ?: 'Sin etiquetas' }}</p><h2>Temas de las preguntas</h2><div class="discover-topic-list">@foreach($topics as $topic)<span>{{ $topic }}</span>@endforeach</div><p class="muted">El tiempo mostrado es orientativo, calculado con el límite predeterminado de cada pregunta.</p></div>
</div>
@endsection
