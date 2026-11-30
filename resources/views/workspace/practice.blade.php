@extends('layouts.app')
@section('title','Practicar | Cojud')
@section('body-class','play-live')
@section('content')
<div class="practice-wrap">
<a class="back-link" href="{{ route('workspace','learn') }}">← Volver a Aprender</a>
<h1>{{ $quiz->title }}</h1>
<section class="game-panel" id="practice-stage" aria-label="Práctica individual"></section>
<noscript>Activa JavaScript para practicar.</noscript>
</div>
<script>
(() => {
    const questions = {{ \Illuminate\Support\Js::from($questions) }};
    const stage = document.getElementById('practice-stage');
    let index = 0, score = 0;
    const el = (tag, text, cls) => {
        const node = document.createElement(tag);
        if(text !== undefined) node.textContent = text;
        if(cls) node.className = cls;
        return node;
    };
    function render() {
        stage.replaceChildren();
        if (index >= questions.length) {
            stage.append(el('h2','¡Práctica completada!','question-title'), el('p',score+' de '+questions.length+' respuestas correctas','practice-result'));
            const again = el('button','Volver a practicar','btn btn-primary');
            again.onclick = () => { index=0; score=0; render(); };
            stage.append(again);
            return;
        }
        const q = questions[index], selected = new Set();
        stage.append(el('p','Pregunta '+(index+1)+' de '+questions.length,'eyebrow'));
        const progress = el('progress');
        progress.max=questions.length; progress.value=index+1; progress.setAttribute('aria-label','Progreso');
        stage.append(progress,el('h2',q.text,'question-title'));
        if(q.media_url&&q.media_type&&q.media_alt){try{const url=new URL(q.media_url);if(url.protocol==='https:'){const link=el('a','Abrir recurso: '+q.media_alt,'btn btn-outline');link.href=url.href;link.target='_blank';link.rel='noopener noreferrer';stage.append(link);}}catch(_){}}
        const multiple = q.type==='multiple_choice';
        stage.append(el('p',multiple?'Selecciona todas las respuestas correctas.':'Selecciona una respuesta.','muted'));
        const grid=el('div',undefined,'answer-grid'), buttons=[];
        q.options.forEach((option,i)=>{
            const button=el('button',undefined,'game-answer');
            button.type='button';
            button.append(el('span',String.fromCharCode(65+i),'answer-letter'),el('span',option.text));
            button.setAttribute('aria-pressed','false');
            button.onclick=()=>{
                if (!multiple) { selected.clear(); selected.add(option.id); check(); return; }
                if(selected.has(option.id)) selected.delete(option.id); else selected.add(option.id);
                button.classList.toggle('selected',selected.has(option.id));
                button.setAttribute('aria-pressed',String(selected.has(option.id)));
                confirm.disabled=selected.size===0;
            };
            buttons.push(button);grid.append(button);
        });
        stage.append(grid);
        const feedback=el('div',undefined,'practice-feedback');feedback.setAttribute('role','status');
        const confirm=el('button','Confirmar respuestas','btn btn-primary');confirm.disabled=true;confirm.onclick=check;
        if(multiple) stage.append(confirm);
        stage.append(feedback);
        let checked=false;
        function check(){
            if(checked||!selected.size)return;
            checked=true;
            const correct=q.options.filter(o=>o.correct).map(o=>o.id);
            const ok=correct.length===selected.size&&correct.every(id=>selected.has(id));
            if(ok)score++;
            buttons.forEach((button,i)=>{button.disabled=true;button.classList.remove('selected');button.classList.add(q.options[i].correct?'correct-answer':'wrong-answer');});
            confirm.remove();
            feedback.append(el('strong',ok?'¡Correcto!':'Revisa la respuesta correcta.'),el('p',q.explanation||'Respuesta: '+q.options.filter(o=>o.correct).map(o=>o.text).join(', ')));
            const next=el('button',index+1===questions.length?'Ver resultado':'Siguiente pregunta','btn btn-primary');
            next.onclick=()=>{index++;render();};
            feedback.append(next);next.focus();
        }
    }
    render();
})();
</script>
@endsection
