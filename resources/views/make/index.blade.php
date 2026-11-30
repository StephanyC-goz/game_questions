@extends('layouts.app')
@section('title','Crear | Cojud')
@section('body-class','discover-page make-page')
@section('content')
<section class="study-intro cojud-hero"><div><span class="discover-overline">COJUD · CREA SIN LÍMITES</span><h1>Convierte tus ideas en preguntas</h1><p>Prepara un cuestionario para tu clase, una reunión o una noche de juegos. Empieza desde cero o adapta una plantilla.</p></div><img src="{{ asset('cojud-hero.svg') }}" class="hero-mascot" alt=""></section>
<section class="discover-section"><div class="discover-heading"><h2>Herramientas rápidas para empezar</h2></div><div class="study-actions">
<a class="study-action study-orange" href="{{ route('make.editor') }}"><span class="action-icon"><x-cojud-icon name="create"/></span><div><strong>Crea desde cero</strong><small>Editor visual de preguntas y respuestas</small><b>Crear nuevo →</b></div></a>
<a class="study-action study-purple" href="{{ route('make.editor',['mode'=>'ai']) }}"><span class="action-icon"><x-cojud-icon name="spark"/></span><div><strong>Genera con IA</strong><small>Transforma un tema en preguntas editables</small><b>Empezar →</b></div></a>
<a class="study-action study-blue" href="{{ route('make.editor',['mode'=>'pdf']) }}"><span class="action-icon"><x-cojud-icon name="file"/></span><div><strong>Preguntas desde PDF</strong><small>Usa tus documentos como material de referencia</small><b>Subir PDF →</b></div></a>
<a class="study-action study-green" href="{{ route('make.editor',['mode'=>'csv']) }}"><span class="action-icon"><x-cojud-icon name="cards"/></span><div><strong>Importa preguntas</strong><small>Agrega tu banco desde un archivo CSV</small><b>Importar →</b></div></a>
</div></section>
<section class="discover-section"><div class="discover-heading"><h2>Plantillas listas para personalizar</h2></div><p class="muted">Elige un tema y modifica sus preguntas. Cada plantilla genera una copia, nunca modifica el original.</p><div class="discover-scroll featured-row">
@foreach($starter as $key=>$item)
<article class="discover-card"><div class="discover-card-cover category-{{ $item['category'] }}"><x-cojud-icon :name="['tecnologia'=>'screen','programacion'=>'code','redes'=>'network','matematica'=>'math','idiomas'=>'language','general'=>'globe'][$item['category']] ?? 'spark'" class="discover-cover-symbol"/><span class="discover-cover-label">PLANTILLA · {{ count($item['questions']) }} preguntas</span><strong>{{ $item['title'] }}</strong></div><div class="discover-card-content"><p>{{ $item['description'] }}</p><a class="btn btn-primary btn-block" href="{{ route('make.editor',['starter'=>$key]) }}">Usar plantilla</a></div></article>
@endforeach
@foreach($templates as $template)
<article class="discover-card"><div class="discover-card-cover category-{{ $template->category }}"><span class="discover-cover-label">PLANTILLA · {{ $template->questions_count }} preguntas</span><strong>{{ $template->title }}</strong></div><div class="discover-card-content"><p>{{ \Illuminate\Support\Str::limit($template->description??'',100) }}</p><a class="btn btn-primary btn-block" href="{{ route('make.editor',['template'=>$template->id]) }}">Usar plantilla</a></div></article>
@endforeach
</div></section>
@auth
<section class="discover-section"><div class="discover-heading"><h2>Mis cuestionarios</h2><a href="{{ route('make.editor') }}">＋ Nuevo</a></div><div class="discover-grid">
@forelse($mine as $quiz)
<article class="discover-card"><div class="discover-card-cover category-{{ $quiz->category }}"><span class="discover-cover-label">{{ $quiz->is_published?'Publicado':'Borrador' }}</span><strong>{{ $quiz->title }}</strong><small>{{ $quiz->questions_count }} preguntas</small></div><div class="discover-card-content"><p>{{ \Illuminate\Support\Str::limit($quiz->description??'Sin descripción',100) }}</p><div class="discover-card-actions"><a class="btn btn-primary btn-sm" href="{{ route('make.edit',$quiz) }}">{{ $quiz->rooms_count?'Editar copia':'Editar' }}</a><a class="btn btn-outline btn-sm" href="{{ route('make.edit',[$quiz,'copy'=>1]) }}">Duplicar</a>@if($quiz->is_published && $quiz->questions_count)<a class="btn btn-outline btn-sm" href="{{ route('rooms.create',['quiz_id'=>$quiz->id]) }}">Presentar</a>@endif</div></div></article>
@empty <div class="empty-state"><h3>Todavía no tienes cuestionarios</h3><p>Empieza con una plantilla o crea tu primera pregunta.</p><a class="btn btn-primary" href="{{ route('make.editor') }}">Crear</a></div> @endforelse
</div>{{ $mine->links() }}</section>
@else
<section class="discover-section"><div class="form-card"><h2>Tu biblioteca personal</h2><p>Inicia sesión para guardar, editar y publicar tus cuestionarios.</p><a class="btn btn-primary" href="{{ route('login') }}">Ingresar</a></div></section>
@endauth
<section class="discover-section"><div class="discover-heading"><h2>Otros recursos que puedes crear</h2></div><div class="study-actions"><a class="study-action study-purple" href="{{ route('study.create') }}"><span>▤</span><div><strong>Material de estudio</strong><small>Fichas, problemas, videos y apuntes</small><b>Crear material →</b></div></a><a class="study-action study-blue" href="{{ route('present.create',['mode'=>'canva']) }}"><span>C</span><div><strong>Presentación con Canva</strong><small>Vincula un diseño a una presentación y cuestionario</small><b>Vincular →</b></div></a></div></section>
@endsection
