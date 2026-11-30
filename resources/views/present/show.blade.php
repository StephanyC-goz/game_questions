@extends('layouts.app')
@section('title',$presentation->title.' | Cojud')
@section('body-class','discover-page present-page')
@section('content')
<a class="text-link" href="{{ route('present') }}">← Presentar</a>
<div class="page-heading"><div><h1>{{ $presentation->title }}</h1><p class="muted">Tu presentación privada</p></div><div class="study-owner-actions"><a class="btn btn-outline" href="{{ route('present.edit',$presentation) }}">Editar</a><form method="POST" action="{{ route('present.destroy',$presentation) }}" onsubmit="return confirm('¿Eliminar esta presentación?')">@csrf @method('DELETE')<button class="btn btn-danger-ghost">Eliminar</button></form></div></div>
@if($presentation->slides)
<section class="present-player" id="present-player"><div class="present-stage slide-purple" id="present-stage"><div id="slide-content"><h2 id="slide-title"></h2><div id="slide-body"></div><img id="slide-image" alt="" referrerpolicy="no-referrer" hidden></div></div><div class="present-player-controls"><button type="button" class="btn btn-outline" id="prev-slide">← Anterior</button><strong id="slide-counter" aria-live="polite"></strong><button type="button" class="btn btn-primary" id="next-slide">Siguiente →</button><button type="button" class="btn btn-outline" id="fullscreen-slide">Pantalla completa</button></div><div class="present-notes" id="speaker-notes"></div></section>
@endif
@if($presentation->pdf_path)<section class="form-card study-block"><h2>Presentación PDF</h2><iframe class="present-pdf" src="{{ route('present.pdf',$presentation) }}" title="Presentación PDF"></iframe><a class="btn btn-outline" href="{{ route('present.pdf',$presentation) }}" target="_blank" rel="noopener">Abrir PDF en otra pestaña ↗</a></section>@endif
@if($presentation->canva_url)<section class="form-card study-block"><h2>Diseño de Canva</h2><p>Abre el diseño original con los permisos de acceso de Canva.</p><a class="btn btn-primary" href="{{ $presentation->canva_url }}" target="_blank" rel="noopener noreferrer">Abrir Canva ↗</a></section>@endif
@if($quiz)<section class="form-card study-block"><h2>Actividad interactiva</h2><p>{{ $quiz->title }}</p><a class="btn btn-primary" href="{{ route('rooms.create',['quiz_id'=>$quiz->id]) }}" target="_blank" rel="noopener">Iniciar partida en otra pestaña →</a><p class="muted">La partida se ejecuta en una sala independiente.</p></section>@endif
@if($presentation->slides)
<script>
(()=>{const slides={{ \Illuminate\Support\Js::from($presentation->slides) }},player=document.getElementById('present-player'),stage=document.getElementById('present-stage'),image=document.getElementById('slide-image');let index=0;
function render(){const s=slides[index];stage.className='present-stage slide-'+s.theme;document.getElementById('slide-title').textContent=s.title;document.getElementById('slide-body').textContent=s.body;image.hidden=!s.image;if(s.image){image.src=s.image;image.alt=s.alt;}else{image.removeAttribute('src');image.alt='';}document.getElementById('speaker-notes').textContent=s.notes?'Notas: '+s.notes:'Sin notas del expositor';document.getElementById('slide-counter').textContent=(index+1)+' / '+slides.length;document.getElementById('prev-slide').disabled=index===0;document.getElementById('next-slide').disabled=index===slides.length-1;stage.scrollTop=0;}
function move(step){index=Math.max(0,Math.min(slides.length-1,index+step));render();}
document.getElementById('prev-slide').onclick=()=>move(-1);document.getElementById('next-slide').onclick=()=>move(1);
document.getElementById('fullscreen-slide').onclick=async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await player.requestFullscreen();}catch(_){alert('Tu navegador no permite pantalla completa.');}};
document.addEventListener('keydown',e=>{if(e.target.matches('input,textarea,select,button,a'))return;if(e.key==='ArrowRight'||e.key==='PageDown'){e.preventDefault();move(1);}if(e.key==='ArrowLeft'||e.key==='PageUp'){e.preventDefault();move(-1);}});render();})();
</script>
@endif
@endsection
