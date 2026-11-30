@extends('layouts.app')
@section('title','Descubrir | Cojud')
@section('body-class','discover-page')
@section('content')
@php
$icons=['tecnologia'=>'screen','programacion'=>'code','redes'=>'network','matematica'=>'math','idiomas'=>'language','general'=>'globe'];
$audienceIcons=['todos'=>'people','escolar'=>'book','superior'=>'school','docentes'=>'screen','social'=>'game','empresas'=>'people'];
@endphp
<section class="discover-banner cojud-hero"><div><span class="discover-overline">TU NUEVA AVENTURA DE APRENDIZAJE</span><h1>¡Aprende, juega y supera tus retos!</h1><p>Explora temas, pon a prueba tus conocimientos y compite con tus amigos.</p><div class="hero-buttons"><a class="discover-banner-button" href="#catalogo"><x-cojud-icon name="game"/> Explorar juegos</a><a class="hero-secondary" href="{{ route('study') }}"><x-cojud-icon name="book"/> Empezar a estudiar</a></div></div><img src="{{ asset('cojud-hero.svg') }}" alt="" class="hero-mascot"></section>
<section class="quick-start" aria-label="Accesos rápidos">
@foreach([['study','book','Estudia a tu ritmo','Fichas, videos y ejercicios','mint'],['make','create','Crea tu propio quiz','Preguntas y plantillas','pink'],['present','screen','Juega en vivo','Presenta con tus amigos','blue'],['home','game','Únete con un PIN','Ingresa a una partida','yellow']] as [$route,$icon,$title,$description,$tone])
<a class="quick-card tone-{{ $tone }}" href="{{ route($route) }}"><span class="quick-icon"><x-cojud-icon :name="$icon"/></span><span><strong>{{ $title }}</strong><small>{{ $description }}</small></span><span aria-hidden="true" class="quick-arrow">→</span></a>
@endforeach
</section>
@if(!$hasFilters)
<section class="discover-section">
 <div class="discover-heading"><h2>Explora y descubre más contenido</h2><a href="#catalogo">Ver todos</a></div>
 <div class="discover-scroll category-row">
 @foreach(\App\Models\Quiz::CATEGORIES as $key=>$label)
 <a class="discover-category category-{{ $key }}" href="{{ route('discover',['category'=>$key]) }}"><x-cojud-icon :name="$icons[$key]" class="category-symbol"/><strong>{{ $label }}</strong><small>{{ $categoryCounts[$key] ?? 0 }} cuestionarios</small></a>
 @endforeach
 </div>
</section>
@if($featured->isNotEmpty())
<section class="discover-section">
 <div class="discover-heading"><h2>Contenido destacado</h2><a href="{{ route('discover',['sort'=>'popular']) }}">Ver todos →</a></div>
 <div class="discover-scroll featured-row {{ $featured->count()===1 ? 'featured-single' : '' }}">
 @foreach($featured as $quiz)
 @include('discover.card',['quiz'=>$quiz,'featuredCard'=>true])
 @endforeach
 @if($featured->count()===1)
 <a class="feature-study-callout" href="{{ route('study') }}"><x-cojud-icon name="book"/><div><h3>¡El aprendizaje no termina aquí!</h3><p>Descubre nuestra biblioteca de lecciones, fichas y problemas para practicar otros temas.</p><strong>Explorar materiales →</strong></div></a>
 @endif
 </div>
</section>
@endif
<section class="discover-section">
 <div class="discover-heading"><h2>Colecciones por público</h2><a href="#catalogo">Ver catálogo →</a></div>
 <div class="discover-scroll collection-row">
 @foreach(\App\Models\Quiz::AUDIENCES as $key=>$label)
 <a class="discover-collection" href="{{ route('discover',['audience'=>$key]) }}"><x-cojud-icon :name="$audienceIcons[$key]"/><strong>{{ $label }}</strong><small>{{ $audienceCounts[$key] ?? 0 }} cuestionarios</small></a>
 @endforeach
 </div>
</section>
@if($popular->isNotEmpty())
<section class="discover-section">
 <div class="discover-heading"><h2>Más jugados</h2><a href="{{ route('discover',['sort'=>'popular']) }}">Ver todos →</a></div>
 <div class="discover-scroll featured-row">@foreach($popular as $quiz) @include('discover.card',['quiz'=>$quiz]) @endforeach</div>
</section>
@endif
@endif
<section class="discover-section" id="catalogo">
 <div class="discover-heading"><h2>{{ $hasFilters ? 'Resultados' : 'Recién agregados' }}</h2><span>{{ $quizzes->total() }} cuestionarios</span></div>
 <form class="discover-filter" method="GET" action="{{ route('discover') }}">
 <label class="discover-search-field">Buscar<input name="q" value="{{ $search }}" maxlength="100" placeholder="Título, autor, tema…"></label>
 @foreach(['category'=>['Categoría',\App\Models\Quiz::CATEGORIES],'level'=>['Nivel',\App\Models\Quiz::LEVELS],'audience'=>['Público',\App\Models\Quiz::AUDIENCES],'length'=>['Preguntas',['short'=>'Hasta 10','medium'=>'11 a 25','long'=>'Más de 25']],'sort'=>['Ordenar',['recent'=>'Más recientes','popular'=>'Más jugados','title'=>'Nombre A–Z','questions'=>'Más preguntas']]] as $field=>$info)
 <label>{{ $info[0] }}<select name="{{ $field }}">@if($field!=='sort')<option value="">Todos</option>@endif @foreach($info[1] as $key=>$label)<option value="{{ $key }}" @selected(($filters[$field] ?? ($field==='sort'?'recent':''))===$key)>{{ $label }}</option>@endforeach</select></label>
 @endforeach
 @auth <label class="discover-saved-filter"><input type="checkbox" name="saved" value="1" @checked(($filters['saved'] ?? '')==='1')> Solo favoritos</label>@endauth
 <div class="discover-filter-actions"><button class="btn btn-primary">Aplicar filtros</button><a href="{{ route('discover') }}">Limpiar</a></div>
 </form>
 @if($quizzes->count())
 <div class="discover-grid">@foreach($quizzes as $quiz) @include('discover.card',['quiz'=>$quiz]) @endforeach</div>
 <div class="discover-pagination">{{ $quizzes->links() }}</div>
 @else
 <div class="empty-state"><span>⌕</span><h3>No hay cuestionarios para esta búsqueda</h3><p>Prueba otra categoría o comparte un cuestionario desde Crear.</p><a class="btn btn-primary" href="{{ route('discover') }}">Ver todo el contenido</a></div>
 @endif
</section>
@endsection
