<?php

namespace App\Http\Controllers;

use App\Models\GameAnswer;
use App\Models\GameParticipant;
use App\Models\GameRoom;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomController
{
    public const MODES=['classic'=>'Clásico','teams'=>'Batalla por equipos','survival'=>'Supervivencia','race'=>'Carrera de conocimientos','duel'=>'Duelo 1 vs. 1','roulette'=>'Ruleta de preguntas'];
    private function lives(GameRoom $room, GameParticipant $player): int {
        $through=$room->current_question_index+($room->question_phase==='reveal'||$room->status==='finished'?1:0);
        $previous=array_slice($room->question_order??[],0,$through);
        $correct=$room->answers()->where('game_participant_id',$player->id)->whereIn('question_id',$previous)->where('is_correct',true)->count();
        return max(0,3-count($previous)+$correct);
    }
    public function index(): View
    {
        $rooms=GameRoom::with(['quiz','host'])->withCount('participants')->where('visibility','public')->where('status','lobby')->latest()->limit(30)->get();
        return view('rooms.index',compact('rooms'));
    }

    public function create(): View
    {
        $user=Auth::user();
        $quizzes=Quiz::query()->availableTo($user)->withCount('questions')->orderBy('title')->get();
        return view('rooms.create',compact('quizzes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data=$request->validate([
            'quiz_id'=>['required','integer','exists:quizzes,id'],'title'=>['required','string','max:120'],
            'visibility'=>['required','in:public,private'],'password'=>['nullable','string','min:4','max:64'],
            'max_players'=>['required','integer','min:2','max:200'],'mode'=>['nullable','in:classic,teams,survival,race,duel,roulette'],'powers_enabled'=>['nullable','boolean'],
        ]);
        $quiz=Quiz::with('questions.options')->findOrFail($data['quiz_id']);
        abort_unless($quiz->is_published,403);
        abort_unless($quiz->user_id===Auth::id() || $quiz->is_template || $quiz->is_listed || (Auth::user()->role ?? '')==='admin',403);
        abort_if($quiz->questions->isEmpty(),422,'Agrega preguntas antes de crear una sala.');
        $questionIds=$quiz->questions->pluck('id')->all();
        if($quiz->randomize_questions||($data['mode']??'classic')==='roulette') shuffle($questionIds);
        $optionOrders=[];
        foreach($quiz->questions as $question){
            $ids=$question->options->pluck('id')->all();
            if($quiz->randomize_answers) shuffle($ids);
            $optionOrders[(string)$question->id]=$ids;
        }
        do{$code=Str::upper(Str::random(6));}while(GameRoom::where('code',$code)->exists());
        $room=GameRoom::create([
            'quiz_id'=>$quiz->id,'host_id'=>Auth::id(),'title'=>$data['title'],'code'=>$code,
            'visibility'=>$data['visibility'],'password_hash'=>$data['visibility']==='private' && filled($data['password'] ?? null)?Hash::make($data['password']):null,
            'mode'=>$data['mode']??'classic','powers_enabled'=>$request->boolean('powers_enabled'),'max_players'=>($data['mode']??'classic')==='duel'?2:$data['max_players'],'status'=>'lobby','question_phase'=>'question',
            'current_question_index'=>0,'question_order'=>$questionIds,'option_orders'=>$optionOrders,
        ]);
        return redirect()->route('rooms.show',$room->code)->with('success','Sala creada. Comparte el código con tus participantes.');
    }

    public function show(string $code): View
    {
        $room=$this->findRoom($code);
        $isHost=$this->isHost($room);
        $participant=$this->participantFor($room);
        if(!$isHost && !$participant) return view('rooms.join',compact('room'));
        return view('rooms.show',compact('room','isHost','participant'));
    }

    public function join(Request $request): RedirectResponse
    {
        $data=$request->validate(['code'=>['required','string','size:6'],'display_name'=>['required','string','max:40'],'password'=>['nullable','string','max:64'],'avatar'=>['nullable','string','max:12']]);
        $room=$this->findRoom($data['code']);
        if($this->isHost($room)||$this->participantFor($room))return redirect()->route('rooms.show',$room->code);
        if($room->status!=='lobby' && !Auth::check())return back()->withErrors(['code'=>'Esta partida ya comenzó o terminó.']);
        if($room->visibility==='private' && $room->password_hash && !Hash::check($data['password'] ?? '',$room->password_hash)) return back()->withErrors(['password'=>'La contraseña no es correcta.']);
        $token=Str::random(64);
        DB::transaction(function()use($room,$data,$token){
            $locked=GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if(Auth::check()){
                $existing=$locked->participants()->where('user_id',Auth::id())->first();
                if($existing){abort_if($existing->kicked,403,'El anfitrión te retiró de la sala.');$existing->update(['session_token'=>hash('sha256',$token),'last_seen_at'=>now()]);return;}
            }
            if($locked->status!=='lobby')throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'Esta partida ya comenzó o terminó.']);
            if($locked->participants()->where('kicked',false)->count()>=$locked->max_players)throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'La sala alcanzó su límite de participantes.']);
            $locked->participants()->create(['user_id'=>Auth::id(),'display_name'=>$data['display_name'],'avatar'=>$data['avatar'] ?? '🎮','session_token'=>hash('sha256',$token),'team'=>$locked->mode==='teams'?($locked->participants()->where('team','blue')->where('kicked',false)->count()<=$locked->participants()->where('team','pink')->where('kicked',false)->count()?'blue':'pink'):null,'score'=>0,'joined_at'=>now(),'last_seen_at'=>now()]);
        });
        $request->session()->put('playlab_participants.'.$room->code,$token);
        return redirect()->route('rooms.show',$room->code);
    }

    public function state(Request $request,string $code): JsonResponse
    {
        $room=$this->findRoom($code);
        $isHost=$this->isHost($room);
        $participant=$this->participantFor($room);
        abort_unless($isHost || $participant,403);

        // Cierre automático al vencer el tiempo: el estado lo decide el servidor.
        if ($room->status === 'running' && $room->question_phase === 'question' && $room->question_started_at) {
            $activeQuestion = $this->currentQuestion($room);
            $limit = $activeQuestion?->time_limit_seconds ?: $room->quiz->time_limit_seconds;
            if ($activeQuestion && now()->greaterThanOrEqualTo($room->question_started_at->copy()->addSeconds($limit))) {
                GameRoom::whereKey($room->id)->where('status','running')->where('question_phase','question')->where('current_question_index',$room->current_question_index)->update(['question_phase'=>'reveal','question_closed_at'=>now()]);
                $room->refresh();
            }
        }

        if($participant) $participant->forceFill(['last_seen_at'=>now()])->save();
        $room->load(['participants'=>fn($q)=>$room->status==='running'&&$room->question_phase==='question'?$q->where('kicked',false)->orderBy('id'):$q->where('kicked',false)->orderByDesc('score')->orderBy('id')]);
        $data=[
            'mode'=>$room->mode,'powers_enabled'=>$room->powers_enabled,'my_double_available'=>$participant && $room->powers_enabled && !$participant->double_used,'my_lives'=>$participant && $room->mode==='survival'?$this->lives($room,$participant):null,'code'=>$room->code,'title'=>$room->title,'status'=>$room->status,'phase'=>$room->question_phase,
            'current_index'=>$room->current_question_index,'total_questions'=>count($room->question_order ?? []),
            'participants'=>$room->participants->map(fn($p)=>['id'=>$p->id,'name'=>$p->display_name,'avatar'=>$p->avatar,'team'=>$p->team,'reaction'=>$p->reaction,'score'=>$room->question_phase==='question' && $room->status==='running' ? 0 : $p->score]),
            'is_host'=>$isHost,'my_participant_id'=>$participant?->id,
            'started_at'=>$room->question_started_at?->toIso8601String(),
            'closed_at'=>$room->question_closed_at?->toIso8601String(),
        ];
        if($room->status==='running' && $room->question_phase==='question'){
            $question=$this->currentQuestion($room);
            if($question){
                $order=$room->option_orders[(string)$question->id] ?? $question->options->pluck('id')->all();
                $options=QuestionOption::whereIn('id',$order)->get()->keyBy('id');
                $data['my_answer'] = $participant
                    ? GameAnswer::where('game_room_id',$room->id)->where('game_participant_id',$participant->id)->where('question_id',$question->id)->exists()
                    : false;
                $data['question']=[
                    'text'=>$question->question_text,'category'=>$question->category,'type'=>$question->question_type,
                    'media_url'=>$question->media_url,'media_type'=>$question->media_type,'media_alt'=>$question->media_alt,
                    'time_limit'=>$question->time_limit_seconds ?: $room->quiz->time_limit_seconds,
                    'options'=>collect($order)->map(fn($id)=>['id'=>$id,'text'=>$options[$id]->option_text ?? ''])->values(),
                ];
            }
        } elseif($room->question_phase==='reveal'){
            $question=$this->currentQuestion($room);
            if($question){
                $order=$room->option_orders[(string)$question->id] ?? $question->options->pluck('id')->all();
                $options=QuestionOption::whereIn('id',$order)->get()->keyBy('id');
                $data['question']=[
                    'text'=>$question->question_text,'category'=>$question->category,'type'=>$question->question_type,
                    'media_url'=>$question->media_url,'media_type'=>$question->media_type,'media_alt'=>$question->media_alt,
                    'explanation'=>$question->explanation,
                    'options'=>collect($order)->map(fn($id)=>['id'=>$id,'text'=>$options[$id]->option_text ?? ''])->values(),
                    'correct_option_ids'=>$question->options()->where('is_correct',true)->pluck('id'),
                    'answer_summary'=>$isHost ? $this->answerSummary($room,$question) : [],
                    'my_result'=>$participant ? $room->answers()->where('game_participant_id',$participant->id)->where('question_id',$question->id)->first(['is_correct','points_awarded']) : null
                ];
            }
        }
        $data['remaining_seconds']=$room->status==='running' && $room->question_phase==='question' && $room->question_started_at && isset($data['question']) ? max(0, (int)ceil($data['question']['time_limit'] - $room->question_started_at->diffInSeconds(now()))) : null;
        $data['leaderboard']=($room->status==='running' && $room->question_phase==='question' ? collect() : $room->participants)->take(10)->values()->map(fn($p,$i)=>['position'=>$i+1,'name'=>$p->display_name,'avatar'=>$p->avatar,'score'=>$p->score]);
        if($room->status!=='running'||$room->question_phase!=='question'){
            if($room->mode==='teams')$data['teams']=collect(['blue','pink'])->map(fn($team)=>['name'=>$team==='blue'?'Equipo azul':'Equipo rosa','score'=>$room->participants->where('team',$team)->sum('score')])->values();
            if(in_array($room->mode,['race','survival'],true)){
                $counts=$room->answers()->where('is_correct',true)->selectRaw('game_participant_id, count(*) as total')->groupBy('game_participant_id')->pluck('total','game_participant_id');
                $through=$room->status==='lobby'?0:min(count($room->question_order??[]),$room->current_question_index+1);
                $data['progress']=$room->participants->map(fn($p)=>['name'=>$p->display_name,'correct'=>(int)($counts[$p->id]??0),'lives'=>max(0,3-$through+(int)($counts[$p->id]??0))])->values();
                $ranked=$room->participants->sortBy([fn($a,$b)=>((int)($counts[$b->id]??0))<=>((int)($counts[$a->id]??0)),['score','desc'],['id','asc']])->values();
                if($room->mode==='race'||$room->mode==='survival')$data['leaderboard']=$ranked->take(10)->map(fn($p,$i)=>['position'=>$i+1,'name'=>$p->display_name,'avatar'=>$p->avatar,'score'=>$p->score]);
            }
        }
        return response()->json($data)->header('Cache-Control','private, no-store');
    }

    public function answer(Request $request,string $code): JsonResponse
    {
        return DB::transaction(function() use($request,$code){
        $room=GameRoom::where('code',Str::upper($code))->lockForUpdate()->firstOrFail();
        abort_unless($room->status==='running' && $room->question_phase==='question',409,'La pregunta ya no está recibiendo respuestas.');
        $participant=$this->participantFor($room);
        abort_unless($participant,403);
        abort_if($room->mode==='survival' && $this->lives($room,$participant)<=0,409,'Ya no tienes vidas. Puedes seguir mirando la partida.');
        $question=$this->currentQuestion($room);
        abort_unless($question,409);
        $data=$request->validate(['option_ids'=>['required','array','min:1','max:6'],'option_ids.*'=>['required','integer','distinct','exists:question_options,id'],'double'=>['sometimes','boolean']]);
        if($question->question_type!=='multiple_choice' && count($data['option_ids'])!==1)abort(422,'Selecciona una sola alternativa.');
        $selected=collect($data['option_ids'])->map(fn($v)=>(int)$v)->sort()->values();
        $valid=$question->options()->pluck('id')->map(fn($v)=>(int)$v)->sort()->values();
        abort_unless($selected->diff($valid)->isEmpty(),422,'Alternativa no válida para esta pregunta.');
        $existing=GameAnswer::where('game_room_id',$room->id)->where('game_participant_id',$participant->id)->where('question_id',$question->id)->exists();
        abort_if($existing,409,'Ya respondiste esta pregunta.');
        $started=$room->question_started_at ?? now();
        $timeLimit=$question->time_limit_seconds ?: $room->quiz->time_limit_seconds;
        $elapsed=max(0,(int)round($started->diffInMilliseconds(now())));
        if($elapsed>$timeLimit*1000) abort(409,'Se acabó el tiempo.');
        $correct=$question->options()->where('is_correct',true)->pluck('id')->map(fn($v)=>(int)$v)->sort()->values();
        $isCorrect=$selected->values()->all()===$correct->values()->all();
        $points=$isCorrect ? max(0,(int)round($question->points * (1-min(1,$elapsed/($timeLimit*1000))))) : 0;
        if($request->boolean('double')){
            abort_unless($room->powers_enabled&&!$participant->double_used,422,'Poder no disponible.');
            $participant->update(['double_used'=>true]);$points*=2;
        }
        DB::transaction(function()use($room,$participant,$question,$selected,$isCorrect,$points,$elapsed){
            GameAnswer::create(['game_room_id'=>$room->id,'game_participant_id'=>$participant->id,'question_id'=>$question->id,'selected_option_ids'=>$selected->all(),'is_correct'=>$isCorrect,'points_awarded'=>$points,'response_time_ms'=>$elapsed,'answered_at'=>now()]);
            $participant->increment('score',$points);
        });
        return response()->json(['saved'=>true]);
        });
    }

    public function start(string $code): RedirectResponse
    {
        $room=$this->findRoom($code);$this->authorizeHost($room);
        abort_unless($room->status==='lobby',409);
        if(in_array($room->mode,['duel','teams'],true)&&$room->participants()->where('kicked',false)->count()<2)throw \Illuminate\Validation\ValidationException::withMessages(['mode'=>'Se necesitan al menos dos jugadores.']);
        abort_unless(GameRoom::whereKey($room->id)->where('status','lobby')->update(['status'=>'running','question_phase'=>'question','current_question_index'=>0,'started_at'=>now(),'question_started_at'=>now(),'question_closed_at'=>null]),409);
        return back()->with('success','¡Partida iniciada!');
    }

    public function reveal(string $code): RedirectResponse
    {
        $room=$this->findRoom($code);$this->authorizeHost($room);
        abort_unless($room->status==='running',409);
        abort_unless(GameRoom::whereKey($room->id)->where('status','running')->where('question_phase','question')->where('current_question_index',$room->current_question_index)->update(['question_phase'=>'reveal','question_closed_at'=>now()]),409);
        return back();
    }

    public function next(string $code): RedirectResponse
    {
        $room=$this->findRoom($code);$this->authorizeHost($room);
        abort_unless($room->status==='running' && $room->question_phase==='reveal',409);
        $transition=GameRoom::whereKey($room->id)->where('status','running')->where('question_phase','reveal')->where('current_question_index',$room->current_question_index);
        $next=$room->current_question_index+1;
        if($next>=count($room->question_order ?? [])){
            abort_unless($transition->update(['status'=>'finished','question_phase'=>'finished']),409);
        }else{
            abort_unless($transition->update(['current_question_index'=>$next,'question_phase'=>'question','question_started_at'=>now(),'question_closed_at'=>null]),409);
        }
        return back();
    }

    public function finish(string $code): RedirectResponse
    {
        $room=$this->findRoom($code);$this->authorizeHost($room);
        $room->update(['status'=>'finished','question_phase'=>'finished','question_closed_at'=>now()]);
        return back()->with('success','Partida finalizada.');
    }

    public function kick(string $code,int $player): JsonResponse {
        $room=$this->findRoom($code);$this->authorizeHost($room);
        DB::transaction(function()use($room,$player){
            $locked=GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status==='lobby',409,'Solo se puede retirar jugadores antes de comenzar.');
            $locked->participants()->whereKey($player)->firstOrFail()->update(['kicked'=>true]);
        });return response()->json(['saved'=>true]);
    }
    public function react(Request $request,string $code): JsonResponse {
        $room=$this->findRoom($code);$p=$this->participantFor($room);abort_unless($p&&$room->status==='lobby',403);
        $data=$request->validate(['reaction'=>['required','in:🎉,👍,🔥,❤️']]);$p->update($data);return response()->json(['saved'=>true]);
    }
    private function findRoom(string $code): GameRoom { return GameRoom::with('quiz')->where('code',Str::upper($code))->firstOrFail(); }
    private function isHost(GameRoom $room): bool { return Auth::check() && ((int)Auth::id()===(int)$room->host_id || (Auth::user()->role ?? '')==='admin'); }
    private function authorizeHost(GameRoom $room): void { abort_unless($this->isHost($room),403); }
    private function participantFor(GameRoom $room): ?GameParticipant
    {
        $token=session('playlab_participants.'.$room->code);
        if(!$token) return null;
        return $room->participants()->where('kicked',false)->where('session_token',hash('sha256',$token))->first();
    }
    private function currentQuestion(GameRoom $room): ?Question
    {
        $id=$room->question_order[$room->current_question_index] ?? null;
        return $id ? Question::with('options')->find($id) : null;
    }
    private function answerSummary(GameRoom $room,Question $question): array
    {
        return $room->answers()->where('question_id',$question->id)->with('participant')->get()
            ->map(fn($answer)=>['name'=>$answer->participant->display_name,'correct'=>$answer->is_correct,'points'=>$answer->points_awarded,'time_ms'=>$answer->response_time_ms])
            ->sortBy('time_ms')->values()->all();
    }
}
