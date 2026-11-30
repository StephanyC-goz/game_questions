@extends('layouts.app')
@section('title','Estudiar | Cojud')
@section('body-class','discover-page study-page')
@section('content')
<section class="study-intro cojud-hero"><div>
  <span class="discover-overline">COJUD · ESTUDIA A TU RITMO</span>
  <h1>Aprende más, a tu manera</h1>
  <p>Lee, mira, memoriza y resuelve ejercicios. Convierte cualquier tema en una oportunidad para aprender.</p>
</div><img src="{{ asset('cojud-hero.svg') }}" class="hero-mascot" alt=""></section>
<section class="discover-section"><a class="quick-card" href="{{ route('student.tools') }}"><span class="quick-icon" style="background:#FFD166"><x-cojud-icon name="clock"/></span><span><strong>Laboratorio de estudio</strong><small>Pomodoro, calculadora, apuntes y tutor IA</small></span><span class="quick-arrow">→</span></a></section><section class="discover-section">
  <div class="discover-heading"><h2>Empieza a estudiar en un minuto</h2></div>
  <div class="study-actions">
    <a class="study-action study-orange" href="{{ route('study.create') }}"><span class="action-icon"><x-cojud-icon name="create"/></span><div><strong>Crea tu material</strong><small>Apuntes, fichas y problemas propios</small><b>Crear nuevo →</b></div></a>
    <a class="study-action study-purple" href="{{ route('study',['format'=>'cards']) }}"><span class="action-icon"><x-cojud-icon name="cards"/></span><div><strong>Fichas de memoria</strong><small>Recuerda los conceptos a tu ritmo</small><b>Ver fichas →</b></div></a>
    <a class="study-action study-blue" href="{{ route('study',['format'=>'video']) }}"><span class="action-icon"><x-cojud-icon name="video"/></span><div><strong>Aprende con videos</strong><small>Explicaciones audiovisuales</small><b>Ver lecciones →</b></div></a>
    <a class="study-action study-green" href="{{ route('study',['format'=>'exercises']) }}"><span class="action-icon"><x-cojud-icon name="math"/></span><div><strong>Resuelve problemas</strong><small>Practica y comprueba tus resultados</small><b>Ver ejercicios →</b></div></a>
  </div>
</section>
<section class="discover-section">
  <div class="discover-heading"><h2>Explora por materia</h2><a href="{{ route('study') }}">Todas las materias</a></div>
  <div class="discover-scroll study-subjects">
    @foreach(\App\Models\StudyLesson::SUBJECTS as $key=>$label)
    <a class="study-subject study-color-{{ $loop->index%6 }}" href="{{ route('study',['subject'=>$key]) }}"><x-cojud-icon :name="['math','science','language','globe','clock','code','network','screen','book','art','spark'][$loop->index]" class="subject-icon"/><strong>{{ $label }}</strong><small>{{ $counts[$key]??0 }} lecciones</small></a>
    @endforeach
  </div>
</section>
<section class="discover-section" id="materiales">
  <div class="discover-heading"><h2>Biblioteca de estudio</h2><a href="{{ route('study.create') }}">＋ Nuevo material</a></div>
  <form class="discover-filter" method="GET" action="{{ route('study') }}">
    <label class="discover-search-field">Buscar tema<input name="q" value="{{ $q }}" maxlength="100" placeholder="Ej. Python, fotosíntesis, inglés"></label>
    <label>Materia<select name="subject"><option value="">Todas</option>@foreach(\App\Models\StudyLesson::SUBJECTS as $key=>$label)<option value="{{ $key }}" @selected(($filters['subject']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Tipo de material<select name="format"><option value="">Todos</option>@foreach(['video'=>'Videos','image'=>'Imágenes y esquemas','cards'=>'Fichas','exercises'=>'Problemas'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['format']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
    @auth <label class="discover-saved-filter"><input type="checkbox" name="mine" value="1" @checked(($filters['mine']??'')==='1')> Mis materiales</label>@endauth
    <div class="discover-filter-actions"><button class="btn btn-primary">Buscar</button><a href="{{ route('study') }}">Limpiar</a></div>
  </form>
  <div class="discover-grid">
  @forelse($lessons as $lesson)
    <article class="discover-card study-card">
      <a class="study-card-cover" href="{{ route('study.show',$lesson) }}">
        @if($lesson->user_id===null && $lesson->image_url)<img src="{{ $lesson->image_url }}" alt="{{ $lesson->image_alt }}" loading="lazy">@else<span aria-hidden="true">▤</span>@endif
      </a>
      <div class="discover-card-content">
        <div class="discover-card-meta"><span>{{ \App\Models\StudyLesson::SUBJECTS[$lesson->subject] }}</span><span>{{ $lesson->user_id?'Privado':'Cojud' }}</span></div>
        <a class="discover-card-title" href="{{ route('study.show',$lesson) }}">{{ $lesson->title }}</a>
        <p>{{ $lesson->description ?: 'Material de repaso personalizado.' }}</p>
        <div class="study-tags"><span>Lectura</span>@if($lesson->video_id)<span>Video</span>@endif @if($lesson->image_url)<span>Imagen</span>@endif @if(count($lesson->cards))<span>{{ count($lesson->cards) }} fichas</span>@endif @if(count($lesson->exercises))<span>{{ count($lesson->exercises) }} ejercicios</span>@endif</div>
        <a class="btn btn-primary btn-block" href="{{ route('study.show',$lesson) }}">Empezar a estudiar →</a>
      </div>
    </article>
  @empty
    <div class="empty-state"><h3>No hay materiales para estos filtros</h3><p>Crea uno sobre cualquier tema o cambia la búsqueda.</p><a class="btn btn-primary" href="{{ route('study.create') }}">Crear material</a></div>
  @endforelse
  </div>
  {{ $lessons->links() }}
</section>
<section class="discover-section">
<div class="discover-heading"><h2>Practica con cuestionarios</h2><a href="{{ route('discover') }}">Ver todos →</a></div>
<div class="discover-grid">
@forelse($quizzes as $quiz)
<article class="discover-card"><div class="discover-card-cover category-{{ $quiz->category }}"><strong>{{ $quiz->title }}</strong><small>{{ $quiz->questions_count }} preguntas</small></div><div class="discover-card-content"><a class="btn btn-primary" href="{{ route('workspace.practice',$quiz) }}">Iniciar práctica</a></div></article>
@empty <p class="muted">No hay cuestionarios disponibles todavía.</p> @endforelse
</div>
</section>
@endsection
