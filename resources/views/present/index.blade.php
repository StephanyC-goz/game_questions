@extends('layouts.app')
@section('title','Presentar | Cojud')
@section('body-class','discover-page present-page')
@section('content')
<section class="study-intro cojud-hero"><div><span class="discover-overline">COJUD · PRESENTA Y CONECTA</span><h1>Haz que tus ideas cobren vida</h1><p>Presenta tus diapositivas, organiza partidas en vivo y convierte una clase o reunión en una experiencia participativa.</p></div><img src="{{ asset('cojud-hero.svg') }}" class="hero-mascot" alt=""></section>
<section class="discover-section">
<div class="discover-heading"><h2>Herramientas rápidas para empezar</h2></div>
<div class="study-actions">
<a class="study-action study-orange" href="{{ route('present.create') }}"><span class="action-icon"><x-cojud-icon name="screen"/></span><div><strong>Crea una presentación</strong><small>Diapositivas, imágenes y notas</small><b>Crear nueva →</b></div></a>
<a class="study-action study-blue" href="{{ route('present.create',['mode'=>'pdf']) }}"><span class="action-icon"><x-cojud-icon name="file"/></span><div><strong>Importa una presentación</strong><small>Sube un PDF de PowerPoint u otro editor</small><b>Importar PDF →</b></div></a>
<a class="study-action study-purple" href="{{ route('present.create',['mode'=>'canva']) }}"><span class="action-icon"><x-cojud-icon name="art"/></span><div><strong>Presenta con Canva</strong><small>Guarda un enlace a tu diseño</small><b>Vincular diseño →</b></div></a>
<a class="study-action study-green" href="{{ route('rooms.create') }}"><span class="action-icon"><x-cojud-icon name="game"/></span><div><strong>Inicia una partida</strong><small>Comparte el código y juega en vivo</small><b>Crear sala →</b></div></a>
</div></section>
@auth
<section class="discover-section" id="mis-presentaciones"><div class="discover-heading"><h2>Mis presentaciones</h2><a href="{{ route('present.create') }}">＋ Nueva presentación</a></div>
<div class="discover-grid">
@forelse($presentations as $presentation)
<article class="discover-card"><a class="discover-card-cover category-tecnologia" href="{{ route('present.show',$presentation) }}"><span class="discover-cover-symbol" aria-hidden="true">▤</span><strong>{{ $presentation->title }}</strong><small>{{ count($presentation->slides) }} diapositivas @if($presentation->pdf_path) · PDF @endif @if($presentation->canva_url) · Canva @endif</small></a><div class="discover-card-content"><div class="discover-card-meta"><span>Privada</span><span>{{ $presentation->updated_at->format('d/m/Y') }}</span></div><div class="discover-card-actions"><a class="btn btn-primary" href="{{ route('present.show',$presentation) }}">Presentar</a><a class="btn btn-outline" href="{{ route('present.edit',$presentation) }}">Editar</a></div></div></article>
@empty <div class="empty-state"><h3>Tu biblioteca está vacía</h3><p>Prepara tu primera exposición.</p><a class="btn btn-primary" href="{{ route('present.create') }}">Crear presentación</a></div> @endforelse
</div></section>
<section class="discover-section"><div class="discover-heading"><h2>Mis partidas e informes</h2><a href="{{ route('rooms.create') }}">＋ Crear sala</a></div>
<div class="present-room-list">
@forelse($rooms as $room)
<article class="present-room"><div><strong>{{ $room->title }}</strong><small>{{ $room->quiz?->title ?? 'Cuestionario' }} · {{ $room->participants_count }} participantes · {{ $room->code }}</small></div><span class="present-status">{{ ['lobby'=>'En espera','running'=>'En curso','finished'=>'Finalizada'][$room->status]??$room->status }}</span><div class="discover-card-actions">@if($room->status!=='finished')<a class="btn btn-primary btn-sm" href="{{ route('rooms.show',$room->code) }}">Abrir sala</a>@endif<a class="btn btn-outline btn-sm" href="{{ route('present.report',$room) }}">Ver informe</a></div></article>
@empty <p class="muted">Tus partidas aparecerán aquí cuando crees una sala.</p> @endforelse
</div></section>
@endauth
<section class="discover-section"><div class="discover-heading"><h2>Presenta en clase, en reuniones o con amigos</h2><a href="{{ route('discover') }}">Explorar más contenido →</a></div>
<div class="discover-scroll study-subjects">
@foreach(\App\Models\Quiz::AUDIENCES as $key=>$label)
<a class="study-subject study-color-{{ $loop->index%6 }}" href="{{ route('present',['audience'=>$key]) }}"><x-cojud-icon :name="['people','book','school','screen','game','people'][$loop->index]" class="subject-icon"/><strong>{{ $label }}</strong><small>Ver cuestionarios</small></a>
@endforeach
</div></section>
@foreach($groups as $audience=>$items)
<section class="discover-section present-collection"><div><h2>{{ \App\Models\Quiz::AUDIENCES[$audience] }}</h2><p>Elige una actividad lista para presentar y compartir con tu grupo.</p><a class="text-link" href="{{ route('present',['audience'=>$audience]) }}">Ver todos →</a></div><div class="discover-scroll featured-row">@foreach($items as $quiz) @include('present.quiz-card') @endforeach</div></section>
@endforeach
<section class="discover-section" id="cuestionarios"><div class="discover-heading"><h2>Cuestionarios listos para presentar</h2><span>{{ $quizzes->total() }} resultados</span></div>
<form class="discover-filter" method="GET" action="{{ route('present') }}">
<label class="discover-search-field">Buscar<input name="q" value="{{ $q }}" maxlength="100" placeholder="Título o tema"></label>
@foreach(['audience'=>['Público',\App\Models\Quiz::AUDIENCES],'category'=>['Categoría',\App\Models\Quiz::CATEGORIES]] as $field=>$info)
<label>{{ $info[0] }}<select name="{{ $field }}"><option value="">Todos</option>@foreach($info[1] as $key=>$label)<option value="{{ $key }}" @selected(($filters[$field]??'')===$key)>{{ $label }}</option>@endforeach</select></label>
@endforeach
<div class="discover-filter-actions"><button class="btn btn-primary">Buscar</button><a href="{{ route('present') }}">Limpiar</a></div></form>
<div class="discover-grid">@forelse($quizzes as $quiz) @include('present.quiz-card') @empty <div class="empty-state"><h3>No hay cuestionarios disponibles</h3><p>Prueba otros filtros o crea un cuestionario.</p><a class="btn btn-primary" href="{{ route('quizzes.create') }}">Crear cuestionario</a></div> @endforelse</div>{{ $quizzes->links() }}
</section>
@endsection
