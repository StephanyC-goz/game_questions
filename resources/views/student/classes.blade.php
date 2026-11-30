@extends('layouts.app')
@section('title','Aulas | Cojud')
@section('content')
<section class="cojud-hero"><div><h1>Mis aulas</h1><p>Crea grupos privados para compartir actividades.</p></div><img class="hero-mascot" src="{{ asset('cojud-hero.svg') }}" alt=""></section>
<div class="discover-grid discover-section"><form class="form-card" method="POST" action="{{ route('student.createClass') }}">@csrf<h2>Crear aula</h2><label>Nombre<input required name="name" maxlength="100"></label><button class="btn btn-primary">Crear</button></form><form class="form-card" method="POST" action="{{ route('student.joinClass') }}">@csrf<h2>Unirme</h2><label>Código de invitación<input required name="code" maxlength="20"></label><button class="btn btn-primary">Unirme al aula</button></form></div>
<div class="discover-grid">@forelse($classes as $class)<article class="form-card"><h2>{{ $class->name }}</h2><a class="btn btn-primary" href="{{ route('student.class',$class->id) }}">Abrir aula</a></article>@empty<p>No perteneces a ningún aula.</p>@endforelse</div>
@endsection