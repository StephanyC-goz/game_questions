@extends('layouts.app')
@section('title','Administración | Cojud')
@section('body-class','discover-page')
@section('content')
<div class="page-heading"><div><h1>Administración</h1><p class="muted">Estadísticas reales y moderación de contenido.</p></div></div>
<div class="stats-grid">@foreach($counts as $label=>$count)<article class="stat-card"><span>{{ $label }}</span><strong>{{ $count }}</strong></article>@endforeach</div>
<section class="discover-section"><h2>Reportes pendientes</h2>@forelse($reports as $report)<article class="form-card"><h3>{{ $report->title }}</h3><p>{{ $report->reason }}</p><small>Reportado por {{ $report->name }}</small><form method="POST" action="{{ route('community.moderate',$report->id) }}" class="make-toolbar">@csrf<button class="btn btn-outline" name="action" value="dismiss">Desestimar</button><button class="btn btn-danger-ghost" name="action" value="unpublish" onclick="return confirm('¿Retirar este cuestionario del catálogo?')">Retirar publicación</button></form></article>@empty<p>No hay reportes pendientes.</p>@endforelse {{ $reports->links() }}</section>
@endsection
