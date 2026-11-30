@extends('layouts.app')
@section('title',($lesson->exists?'Editar':'Crear').' material | Cojud')
@section('body-class','discover-page study-page')
@section('content')
<div class="page-heading"><div><a class="text-link" href="{{ route('study') }}">← Estudiar</a><h1>{{ $lesson->exists?'Editar material':'Crear material de estudio' }}</h1><p class="muted">Tu material es privado. Pega apuntes de cualquier materia y agrega recursos.</p></div></div>
<form class="form-card form-wide study-form" method="POST" action="{{ $lesson->exists?route('study.update',$lesson):route('study.store') }}">
@csrf @if($lesson->exists) @method('PUT') @endif
<label>Título<input name="title" value="{{ old('title',$lesson->title) }}" required maxlength="160" placeholder="Ej. Introducción a química"></label>
<label>Materia<select name="subject">@foreach(\App\Models\StudyLesson::SUBJECTS as $key=>$label)<option value="{{ $key }}" @selected(old('subject',$lesson->subject??'otros')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Descripción<textarea name="description" maxlength="500" rows="2">{{ old('description',$lesson->description) }}</textarea></label>
<label>Apuntes y explicación<textarea name="notes" required maxlength="30000" rows="10" placeholder="Pega tus apuntes, fórmulas, ejemplos o texto de clase aquí.">{{ old('notes',$lesson->notes) }}</textarea></label>
<h2>Recursos audiovisuales</h2>
<label>Enlace de YouTube (opcional)<input name="video_url" value="{{ old('video_url',$lesson->video_id?'https://www.youtube.com/watch?v='.$lesson->video_id:'') }}" placeholder="https://www.youtube.com/watch?v=..." maxlength="2048"></label>
<label>Autor o fuente del video<input name="video_credit" value="{{ old('video_credit',$lesson->video_credit) }}" maxlength="160"></label>
<label>URL de imagen HTTPS (opcional)<input type="url" name="image_url" value="{{ old('image_url',$lesson->image_url) }}" maxlength="2048" placeholder="https://..."></label>
<label>Descripción de la imagen<input name="image_alt" value="{{ old('image_alt',$lesson->image_alt) }}" maxlength="250" placeholder="Explica qué muestra la imagen"></label>
<div class="study-form-section"><h2>Fichas de memoria</h2><p class="muted">Pregunta o concepto por delante y respuesta por detrás.</p>
<div id="card-fields">
@foreach(old('cards',$lesson->cards?:[['front'=>'','back'=>'']]) as $i=>$row)
<div class="study-edit-row"><label>Pregunta<input name="cards[{{ $i }}][front]" value="{{ $row['front']??'' }}" maxlength="500"></label><label>Respuesta<textarea name="cards[{{ $i }}][back]" maxlength="2000" rows="2">{{ $row['back']??'' }}</textarea></label><button class="btn btn-danger-ghost" type="button" data-remove>Quitar</button></div>
@endforeach
</div><button type="button" class="btn btn-outline" data-add="cards">＋ Agregar ficha</button></div>
<div class="study-form-section"><h2>Ejercicios y problemas</h2><p class="muted">Escribe una respuesta breve verificable y una solución paso a paso. Puedes usar ejercicios abiertos y revisar la solución.</p>
<div id="exercise-fields">
@foreach(old('exercises',$lesson->exercises?:[['prompt'=>'','answer'=>'','solution'=>'']]) as $i=>$row)
<div class="study-edit-row"><label>Enunciado<textarea name="exercises[{{ $i }}][prompt]" maxlength="1000" rows="2">{{ $row['prompt']??'' }}</textarea></label><label>Respuesta esperada<input name="exercises[{{ $i }}][answer]" value="{{ $row['answer']??'' }}" maxlength="300"></label><label>Solución<textarea name="exercises[{{ $i }}][solution]" maxlength="3000" rows="3">{{ $row['solution']??'' }}</textarea></label><button class="btn btn-danger-ghost" type="button" data-remove>Quitar</button></div>
@endforeach
</div><button type="button" class="btn btn-outline" data-add="exercises">＋ Agregar problema</button></div>
<div class="form-actions"><a class="btn btn-ghost" href="{{ route('study') }}">Cancelar</a><button class="btn btn-primary">Guardar material</button></div>
</form>
<script>
(() => {
 const groups={cards:{root:document.getElementById('card-fields'),fields:[['front','Pregunta',500],['back','Respuesta',2000]]},exercises:{root:document.getElementById('exercise-fields'),fields:[['prompt','Enunciado',1000],['answer','Respuesta esperada',300],['solution','Solución',3000]]}};
 document.querySelectorAll('[data-add]').forEach(button=>button.addEventListener('click',()=>{
  const type=button.dataset.add,g=groups[type];if(g.root.children.length>=30){alert('Máximo 30 elementos por tipo.');return;}
  const row=document.createElement('div');row.className='study-edit-row';
  g.fields.forEach(([field,label,max])=>{const wrapper=document.createElement('label');wrapper.textContent=label;const input=document.createElement(field==='front'||field==='answer'?'input':'textarea');input.dataset.field=field;input.maxLength=max;wrapper.append(input);row.append(wrapper);});
  const remove=document.createElement('button');remove.type='button';remove.className='btn btn-danger-ghost';remove.dataset.remove='';remove.textContent='Quitar';row.append(remove);g.root.append(row);renumber();row.querySelector('input,textarea').focus();
 }));
 document.querySelector('.study-form').addEventListener('click',event=>{const button=event.target.closest('[data-remove]');if(button){button.closest('.study-edit-row').remove();renumber();}});
 function renumber(){Object.entries(groups).forEach(([type,g])=>[...g.root.children].forEach((row,i)=>row.querySelectorAll('input,textarea').forEach(input=>{const field=input.dataset.field||input.name.match(/\[([^\]]+)\]$/)?.[1];if(field)input.name=type+'['+i+']['+field+']';})));}renumber();
})();
</script>
@endsection
