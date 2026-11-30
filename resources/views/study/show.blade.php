@extends('layouts.app')
@section('title',$lesson->title.' | Cojud')
@section('body-class','discover-page study-page')
@section('content')
<div class="study-lesson">
<a class="text-link" href="{{ route('study') }}">← Volver a Estudiar</a>
<div class="page-heading"><div><span class="eyebrow">{{ \App\Models\StudyLesson::SUBJECTS[$lesson->subject] }}</span><h1>{{ $lesson->title }}</h1><p class="muted">{{ $lesson->description }}</p></div>
@if($lesson->user_id!==null)<div class="study-owner-actions"><a class="btn btn-outline" href="{{ route('study.edit',$lesson) }}">Editar</a><form method="POST" action="{{ route('study.destroy',$lesson) }}" onsubmit="return confirm('¿Eliminar este material?')">@csrf @method('DELETE')<button class="btn btn-danger-ghost">Eliminar</button></form></div>@endif
</div>
<div class="study-progress"><div><strong>Tu progreso</strong><small id="study-progress-text" aria-live="polite">0%</small></div><progress id="study-progress" max="100" value="0"></progress><small>@auth Progreso asociado a tu cuenta y a este navegador. @else Guardado en este navegador. @endauth</small></div>
<nav class="study-jump" aria-label="Recursos de la lección"><a href="#lectura">Lectura</a>@if($lesson->image_url)<a href="#imagen">Imagen</a>@endif @if($lesson->video_id)<a href="#video">Video</a>@endif @if(count($lesson->cards))<a href="#fichas">Fichas</a>@endif @if(count($lesson->exercises))<a href="#ejercicios">Ejercicios</a>@endif</nav>
<section class="form-card study-block" id="lectura"><h2>Lee y comprende</h2><div class="study-notes">{{ $lesson->notes }}</div><button type="button" class="btn btn-outline" data-complete="reading">Marcar lectura como terminada</button></section>
@if($lesson->image_url)
<section class="form-card study-block" id="imagen"><h2>Aprende de forma visual</h2>
@if($lesson->user_id===null)<img class="study-diagram" src="{{ $lesson->image_url }}" alt="{{ $lesson->image_alt }}">@else<button type="button" id="load-image" class="btn btn-outline">Cargar imagen externa</button><img id="external-image" class="study-diagram" data-src="{{ $lesson->image_url }}" referrerpolicy="no-referrer" alt="{{ $lesson->image_alt }}" hidden>@endif
<p>{{ $lesson->image_alt }}</p><button type="button" class="btn btn-outline" data-complete="image">Marcar imagen revisada</button></section>
@endif
@if($lesson->video_id)
<section class="form-card study-block" id="video"><h2>Video de apoyo</h2><p class="muted">{{ $lesson->video_credit ?: 'Video de YouTube' }} · Necesita Internet.</p>
<div class="study-video" id="study-video"><button type="button" class="btn btn-primary" id="load-video">▶ Reproducir video</button></div><a class="text-link" href="https://www.youtube.com/watch?v={{ $lesson->video_id }}" target="_blank" rel="noopener noreferrer">Abrir en YouTube ↗</a><button type="button" class="btn btn-outline" data-complete="video">Marcar video revisado</button></section>
@endif
@if(count($lesson->cards))
<section class="form-card study-block" id="fichas"><h2>Fichas de memoria</h2><p id="card-counter" aria-live="polite"></p><button type="button" id="flashcard" class="study-flashcard"></button><div class="study-card-controls"><button type="button" class="btn btn-outline" id="card-prev">← Anterior</button><button type="button" class="btn btn-primary" id="card-known">Ya la sé</button><button type="button" class="btn btn-outline" id="card-next">Siguiente →</button></div><p class="muted">Pulsa la ficha para ver la respuesta. Marca las que ya recuerdas.</p></section>
@endif
@if(count($lesson->exercises))
<section class="form-card study-block" id="ejercicios"><h2>Problemas y ejercicios</h2><p class="muted">Escribe tu respuesta y comprueba el resultado. Las respuestas abiertas se pueden revisar manualmente.</p>
@foreach($lesson->exercises as $i=>$exercise)
<article class="study-problem"><h3>{{ $loop->iteration }}. {{ $exercise['prompt'] }}</h3><label>Tu respuesta<input maxlength="300" id="response-{{ $i }}" autocomplete="off"></label><div class="study-card-controls"><button class="btn btn-primary" type="button" data-check="{{ $i }}">Comprobar</button><button class="btn btn-outline" type="button" data-solution="{{ $i }}">Ver solución</button><button class="btn btn-outline" type="button" data-complete="exercise-{{ $i }}">Marcar revisado</button></div><p id="feedback-{{ $i }}" role="status"></p><div class="study-solution" id="solution-{{ $i }}" hidden><strong>Respuesta: {{ $exercise['answer'] }}</strong><p>{{ $exercise['solution'] }}</p></div></article>
@endforeach
</section>
@endif
<button type="button" id="reset-progress" class="btn btn-outline">Reiniciar progreso de esta lección</button>
</div>
<script>
(() => {
 const cards={{ \Illuminate\Support\Js::from($lesson->cards) }},exercises={{ \Illuminate\Support\Js::from($lesson->exercises) }},video={{ \Illuminate\Support\Js::from($lesson->video_id) }};
 const storageKey={{ \Illuminate\Support\Js::from('cojud.study.'.(auth()->id()??'guest').'.'.$lesson->id.'.'.$lesson->updated_at->timestamp) }};
 const required=['reading',...(@json((bool)$lesson->image_url)?['image']:[]),...(video?['video']:[]),...cards.map((_,i)=>'card-'+i),...exercises.map((_,i)=>'exercise-'+i)];
 const cloud=@auth {{ \Illuminate\Support\Js::from(['url'=>route('study.progress',$lesson),'version'=>$lesson->updated_at->timestamp,'saved'=>\Illuminate\Support\Facades\DB::table('study_progress')->where('user_id',auth()->id())->where('study_lesson_id',$lesson->id)->where('lesson_version',$lesson->updated_at->timestamp)->value('completed')]) }} @else null @endauth;
 let completed=new Set();try{const saved=JSON.parse(localStorage.getItem(storageKey)||'[]');if(Array.isArray(saved))completed=new Set(saved.filter(key=>required.includes(key)));}catch(_){}
 if(cloud?.saved){try{completed=new Set(JSON.parse(cloud.saved).filter(key=>required.includes(key)));}catch(_){}}
 let syncTimer;
 function sync(){if(!cloud)return;clearTimeout(syncTimer);syncTimer=setTimeout(async()=>{try{await fetch(cloud.url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({version:cloud.version,completed:[...completed]})});}catch(_){}},300);}
 function update(){sync();try{localStorage.setItem(storageKey,JSON.stringify([...completed]));}catch(_){}const pct=Math.round(completed.size/required.length*100);document.getElementById('study-progress').value=pct;document.getElementById('study-progress-text').textContent=pct+'% · '+completed.size+' de '+required.length+' actividades';document.querySelectorAll('[data-complete]').forEach(b=>{const done=completed.has(b.dataset.complete);b.setAttribute('aria-pressed',String(done));b.classList.toggle('study-done',done);if(!b.dataset.original)b.dataset.original=b.textContent;b.textContent=done?'✓ Revisado':b.dataset.original;});}
 function mark(key){completed.add(key);update();}
 document.querySelectorAll('[data-complete]').forEach(b=>b.onclick=()=>{const key=b.dataset.complete;completed.has(key)?completed.delete(key):completed.add(key);update();});
 document.getElementById('load-video')?.addEventListener('click',()=>{const frame=document.createElement('iframe');frame.src='https://www.youtube-nocookie.com/embed/'+video;frame.title='Video educativo';frame.referrerPolicy='strict-origin-when-cross-origin';frame.allow='encrypted-media; picture-in-picture; fullscreen';frame.allowFullscreen=true;document.getElementById('study-video').replaceChildren(frame);});
 document.getElementById('load-image')?.addEventListener('click',event=>{const img=document.getElementById('external-image');img.src=img.dataset.src;img.hidden=false;event.currentTarget.hidden=true;});
 let current=0,flipped=false;const flash=document.getElementById('flashcard');
 function cardRender(){if(!flash)return;flash.textContent=flipped?cards[current].back:cards[current].front;flash.setAttribute('aria-label',flash.textContent+' — '+(flipped?'respuesta':'pregunta')+'. Pulsa para voltear.');document.getElementById('card-counter').textContent='Ficha '+(current+1)+' de '+cards.length+(completed.has('card-'+current)?' · ✓ Aprendida':'');document.getElementById('card-known').textContent=completed.has('card-'+current)?'✓ Ya aprendida':'Ya la sé';}
 if(flash){flash.onclick=()=>{flipped=!flipped;cardRender();};document.getElementById('card-prev').onclick=()=>{current=(current+cards.length-1)%cards.length;flipped=false;cardRender();};document.getElementById('card-next').onclick=()=>{current=(current+1)%cards.length;flipped=false;cardRender();};document.getElementById('card-known').onclick=()=>{mark('card-'+current);current=(current+1)%cards.length;flipped=false;cardRender();};cardRender();}
 const normalize=s=>String(s).trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/\s+/g,' ');
 document.querySelectorAll('[data-check]').forEach(b=>b.onclick=()=>{const i=Number(b.dataset.check),input=document.getElementById('response-'+i),out=document.getElementById('feedback-'+i);if(!input.value.trim()){out.textContent='Escribe una respuesta primero.';return;}const a=normalize(input.value),expected=normalize(exercises[i].answer);const numeric=/^-?\d+(?:[.,]\d+)?$/;const ok=a===expected||(numeric.test(a)&&numeric.test(expected)&&Number(a.replace(',','.'))===Number(expected.replace(',','.')));out.textContent=ok?'¡Correcto!':'No coincide con la respuesta esperada. Revisa la solución; si tu respuesta es equivalente, márcala como revisada.';if(ok)mark('exercise-'+i);document.getElementById('solution-'+i).hidden=false;});
 document.querySelectorAll('[data-solution]').forEach(b=>b.onclick=()=>{const solution=document.getElementById('solution-'+b.dataset.solution);solution.hidden=!solution.hidden;});
 document.getElementById('reset-progress').onclick=()=>{if(confirm('¿Reiniciar el progreso de esta lección?')){completed.clear();update();cardRender();}};
 update();
})();
</script>
@endsection
