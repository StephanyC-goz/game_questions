@extends('layouts.app')
@section('title','Practicar | Cojud')
@section('body-class','play-live')
@section('content')
<div class="practice-wrap">
<a class="back-link" href="{{ route('workspace','learn') }}">← Volver a Aprender</a>
<h1>{{ $quiz->title }}</h1>
<div class="form-card practice-modes"><label>Modo individual<select id="practice-mode"><option value="normal">Repaso libre</option><option value="exam">Simulacro de examen</option><option value="escape">Escape: desbloquea preguntas</option><option value="memory">Memoria: relaciona preguntas y respuestas</option></select></label><button class="btn btn-primary" id="practice-restart">Comenzar modo</button><p id="practice-clock" role="status"></p></div><section class="game-panel" id="practice-stage" aria-label="Práctica individual"></section>
<noscript>Activa JavaScript para practicar.</noscript>
</div>
<script>
(() => {
    const questions = {{ \Illuminate\Support\Js::from($questions) }};
    const stage = document.getElementById('practice-stage');
    let index = 0, score = 0, mode='normal', deadline=0, clock=null, mistakes=[];
    const el = (tag, text, cls) => {
        const node = document.createElement(tag);
        if(text !== undefined) node.textContent = text;
        if(cls) node.className = cls;
        return node;
    };
    function begin(){clearInterval(clock);index=0;score=0;mistakes=[];mode=document.getElementById('practice-mode').value;document.getElementById('practice-clock').textContent='';
      if(mode==='memory'){memory();return;}
      if(mode==='exam'){deadline=Date.now()+Math.max(60,questions.length*30)*1000;clock=setInterval(()=>{const left=Math.max(0,Math.ceil((deadline-Date.now())/1000));document.getElementById('practice-clock').textContent='Tiempo restante: '+Math.floor(left/60)+':'+String(left%60).padStart(2,'0');if(!left){clearInterval(clock);index=questions.length;render();}},250);}
      render();
    }
    function memory(){
      stage.replaceChildren();const sample=questions.slice(0,6);if(!sample.length){stage.append(el('p','Sin preguntas.'));return;}
      const cards=sample.flatMap((q,i)=>[{id:i,text:q.text,kind:'Pregunta'},{id:i,text:q.options.filter(o=>o.correct).map(o=>o.text).join(' / '),kind:'Respuesta'}]);
      for(let i=cards.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[cards[i],cards[j]]=[cards[j],cards[i]];}
      let selected=null,matched=0,locked=false;const status=el('p','Encuentra las parejas.','muted'),grid=el('div',undefined,'memory-grid');stage.append(el('h2','Juego de memoria'),status,grid);
      cards.forEach((card,i)=>{const b=el('button','?','memory-card');b.type='button';b.onclick=()=>{if(locked||b.disabled||selected?.i===i)return;b.textContent=card.kind+': '+card.text;if(!selected){selected={i,b,card};return;}const previous=selected;selected=null;if(previous.card.id===card.id){b.disabled=previous.b.disabled=true;b.classList.add('matched');previous.b.classList.add('matched');matched++;status.textContent=matched===sample.length?'¡Todas las parejas encontradas!':matched+' de '+sample.length+' parejas';}else{locked=true;setTimeout(()=>{previous.b.textContent='?';b.textContent='?';locked=false;},1300);}};grid.append(b);});
    }
    document.getElementById('practice-restart').onclick=begin;
    function render() {
        stage.replaceChildren();
        if (index >= questions.length) {
            stage.append(el('h2','¡Práctica completada!','question-title'), el('p',score+' de '+questions.length+' respuestas correctas','practice-result'));
            clearInterval(clock);
            if(mistakes.length){const review=el('details');review.append(el('summary','Revisar errores'));mistakes.forEach(q=>review.append(el('h3',q.text),el('p',q.options.filter(o=>o.correct).map(o=>o.text).join(', ')),el('p',q.explanation||'')));stage.append(review);}
            const again = el('button','Volver a practicar','btn btn-primary');
            again.onclick = begin;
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
            if(mode==='escape'&&!ok){checked=false;selected.clear();buttons.forEach(b=>{b.classList.remove('selected');b.setAttribute('aria-pressed','false');});confirm.disabled=true;feedback.replaceChildren(el('p','Cerradura bloqueada. Vuelve a intentarlo.'));return;}
            if(ok)score++;else mistakes.push(q);
            if(mode==='exam'){index++;render();return;}
            buttons.forEach((button,i)=>{button.disabled=true;button.classList.remove('selected');button.classList.add(q.options[i].correct?'correct-answer':'wrong-answer');});
            confirm.remove();
            feedback.append(el('strong',ok?'¡Correcto!':'Revisa la respuesta correcta.'),el('p',q.explanation||'Respuesta: '+q.options.filter(o=>o.correct).map(o=>o.text).join(', ')));
            const next=el('button',index+1===questions.length?'Ver resultado':'Siguiente pregunta','btn btn-primary');
            next.onclick=()=>{index++;render();};
            feedback.append(next);next.focus();
        }
    }
    begin();
})();
</script>
@endsection
