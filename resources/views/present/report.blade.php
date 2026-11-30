@extends('layouts.app')
@section('title','Informe de partida | Cojud')
@section('body-class','discover-page present-page')
@section('content')
<a class="text-link" href="{{ route('present') }}">← Presentar</a>
<div class="page-heading"><div><h1>{{ $room->title }}</h1><p class="muted">Informe de partida · {{ $room->code }}</p></div><a class="btn btn-primary" href="{{ route('present.csv',$room) }}">Descargar CSV</a></div>
<div class="stats-grid"><article class="stat-card"><span>Participantes</span><strong>{{ $participants->count() }}</strong></article><article class="stat-card"><span>Respuestas registradas</span><strong>{{ $stats->sum('answered') }}</strong></article><article class="stat-card"><span>Respuestas correctas</span><strong>{{ $stats->sum('correct') }}</strong></article></div>
<div class="form-card present-report"><table><thead><tr><th>Posición</th><th>Participante</th><th>Puntos</th><th>Respondidas</th><th>Correctas</th></tr></thead><tbody>@forelse($participants as $participant) @php $s=$stats->get($participant->id); @endphp<tr><td>{{ $loop->iteration }}</td><td>{{ $participant->display_name }}</td><td>{{ $participant->score }}</td><td>{{ $s->answered??0 }}</td><td>{{ $s->correct??0 }}</td></tr>@empty<tr><td colspan="5">Todavía no hay participantes.</td></tr>@endforelse</tbody></table></div>
@endsection
