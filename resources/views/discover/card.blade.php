@php
$category=\App\Models\Quiz::CATEGORIES[$quiz->category] ?? 'Cultura general';
$isSaved=in_array($quiz->id,$savedIds);
@endphp
<article class="discover-card">
 <a class="discover-card-cover category-{{ $quiz->category }}" href="{{ route('discover.show',$quiz) }}"><x-cojud-icon :name="['tecnologia'=>'screen','programacion'=>'code','redes'=>'network','matematica'=>'math','idiomas'=>'language','general'=>'globe'][$quiz->category] ?? 'spark'" class="discover-cover-symbol"/><span class="discover-cover-label">{{ $category }}</span><strong>{{ $quiz->title }}</strong><small>{{ $quiz->questions_count }} preguntas</small></a>
 <div class="discover-card-content">
 <div class="discover-card-meta"><span>{{ \App\Models\Quiz::LEVELS[$quiz->level] ?? 'Todos los niveles' }}</span><span>{{ max(1,ceil($quiz->questions_count*$quiz->time_limit_seconds/60)) }} min aprox.</span></div>
 
 <p>{{ \Illuminate\Support\Str::limit($quiz->description ?: 'Pon a prueba tus conocimientos.',95) }}</p>
 <div class="discover-card-meta"><span>Por {{ $quiz->user?->name ?? 'Cojud' }}</span><span>{{ $quiz->plays_count }} partidas</span></div>
 <div class="discover-card-actions">
 <a class="btn btn-primary btn-sm" href="{{ route('workspace.practice',$quiz) }}">Practicar</a>
 <a class="btn btn-outline btn-sm" href="{{ route('rooms.create',['quiz_id'=>$quiz->id]) }}">Presentar</a>
 @auth
 <form method="POST" action="{{ route('discover.favorite',$quiz) }}">@csrf<input type="hidden" name="saved" value="{{ $isSaved?'0':'1' }}"><button type="submit" class="discover-heart {{ $isSaved?'is-saved':'' }}" aria-pressed="{{ $isSaved?'true':'false' }}" aria-label="{{ $isSaved?'Quitar de favoritos':'Guardar en favoritos' }} {{ $quiz->title }}">{{ $isSaved?'♥':'♡' }}</button></form>
 @else
 <a class="discover-heart" href="{{ route('login') }}" aria-label="Inicia sesión para guardar en favoritos">♡</a>
 @endauth
 </div>
 </div>
</article>
