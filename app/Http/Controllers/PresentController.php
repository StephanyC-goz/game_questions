<?php
namespace App\Http\Controllers;
use App\Models\Presentation;
use App\Models\Quiz;
use App\Models\GameRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PresentController {
    public function index(Request $request) {
        $filters=$request->validate(['q'=>['nullable','string','max:100'],'audience'=>['nullable',Rule::in(array_keys(Quiz::AUDIENCES))],'category'=>['nullable',Rule::in(array_keys(Quiz::CATEGORIES))]]);
        $query=Quiz::availableTo($request->user())->with('user:id,name')->withCount('questions')->withCount(['rooms as plays_count'=>fn($q)=>$q->where('status','finished')]);
        $q=trim($filters['q']??'');
        if($q!=='')$query->where(fn($s)=>$s->where('title','like','%'.$q.'%')->orWhere('description','like','%'.$q.'%')->orWhere('tags','like','%'.$q.'%'));
        foreach(['audience','category'] as $field)if(!empty($filters[$field]))$query->where($field,$filters[$field]);
        $quizzes=(clone $query)->latest()->paginate(12)->withQueryString();
        $groups=[];
        if(!array_filter($filters))foreach(['escolar','superior','docentes','social','empresas'] as $audience){
            $group=(clone $query)->where('audience',$audience)->latest()->limit(6)->get();
            if($group->isNotEmpty())$groups[$audience]=$group;
        }
        $presentations=$request->user()?Presentation::where('user_id',$request->user()->id)->latest()->limit(12)->get():collect();
        $rooms=$request->user()?GameRoom::where('host_id',$request->user()->id)->with('quiz')->withCount('participants')->latest()->limit(15)->get():collect();
        return view('present.index',compact('filters','q','quizzes','groups','presentations','rooms'));
    }
    public function create(Request $request) {
        return view('present.form',['presentation'=>new Presentation(),'quizzes'=>Quiz::availableTo($request->user())->orderBy('title')->get()]);
    }
    public function edit(Request $request,Presentation $presentation) {
        $this->owner($request,$presentation);
        return view('present.form',compact('presentation')+['quizzes'=>Quiz::availableTo($request->user())->orderBy('title')->get()]);
    }
    public function store(Request $request) {
        $data=$this->validated($request);
        $data['user_id']=$request->user()->id;
        if($request->hasFile('pdf'))$data['pdf_path']=$request->file('pdf')->store('presentations','local');
        $presentation=Presentation::create($data);
        return redirect()->route('present.show',$presentation)->with('success','Presentación guardada.');
    }
    public function update(Request $request,Presentation $presentation) {
        $this->owner($request,$presentation);
        $data=$this->validated($request,$presentation);
        $old=$presentation->pdf_path;
        if($request->hasFile('pdf'))$data['pdf_path']=$request->file('pdf')->store('presentations','local');
        elseif($request->boolean('remove_pdf'))$data['pdf_path']=null;
        $presentation->update($data);
        if($old && $old!==$presentation->pdf_path)Storage::disk('local')->delete($old);
        return redirect()->route('present.show',$presentation)->with('success','Presentación actualizada.');
    }
    public function show(Request $request,Presentation $presentation) {
        $this->owner($request,$presentation);
        $quiz=Quiz::availableTo($request->user())->whereKey($presentation->quiz_id)->first();
        return view('present.show',compact('presentation','quiz'));
    }
    public function pdf(Request $request,Presentation $presentation) {
        $this->owner($request,$presentation);
        abort_unless($presentation->pdf_path && Storage::disk('local')->exists($presentation->pdf_path),404);
        return response()->file(Storage::disk('local')->path($presentation->pdf_path),['Content-Type'=>'application/pdf','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
    public function destroy(Request $request,Presentation $presentation) {
        $this->owner($request,$presentation);
        $path=$presentation->pdf_path;$presentation->delete();
        if($path)Storage::disk('local')->delete($path);
        return redirect()->route('present')->with('success','Presentación eliminada.');
    }
    public function report(Request $request,GameRoom $room) {
        abort_unless((int)$room->host_id===(int)$request->user()->id,404);
        $participants=$room->participants()->orderByDesc('score')->orderBy('id')->get();
        $stats=$room->answers()->selectRaw('game_participant_id, COUNT(*) as answered, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct')->groupBy('game_participant_id')->get()->keyBy('game_participant_id');
        return view('present.report',compact('room','participants','stats'));
    }
    public function csv(Request $request,GameRoom $room) {
        abort_unless((int)$room->host_id===(int)$request->user()->id,404);
        $participants=$room->participants()->orderByDesc('score')->orderBy('id')->get();
        $stats=$room->answers()->selectRaw('game_participant_id, COUNT(*) as answered, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct')->groupBy('game_participant_id')->get()->keyBy('game_participant_id');
        return response()->streamDownload(function() use($participants,$stats){
            $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['Posición','Participante','Puntos','Respondidas','Correctas'],',','"','');
            foreach($participants as $i=>$p){$name=$p->display_name;if(preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$name))$name="'".$name;$s=$stats->get($p->id);fputcsv($out,[$i+1,$name,$p->score,$s->answered??0,$s->correct??0],',','"','');}fclose($out);
        },'resultados-'.$room->code.'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
    private function owner(Request $request,Presentation $presentation):void {abort_unless((int)$presentation->user_id===(int)$request->user()->id,404);}
    private function validated(Request $request,?Presentation $presentation=null):array {
        $data=$request->validate(['title'=>['required','string','max:160'],'slides'=>['nullable','array','max:50'],'slides.*.title'=>['nullable','string','max:160'],'slides.*.body'=>['nullable','string','max:6000'],'slides.*.notes'=>['nullable','string','max:3000'],'slides.*.image'=>['nullable','url:https','max:2048'],'slides.*.alt'=>['nullable','string','max:200'],'slides.*.theme'=>['nullable','in:purple,blue,green,white'],'pdf'=>['nullable','file','mimes:pdf','max:20480'],'remove_pdf'=>['nullable','boolean'],'canva_url'=>['nullable','url:https','max:2048'],'quiz_id'=>['nullable','integer']]);
        if(!empty($data['quiz_id'])&&!Quiz::availableTo($request->user())->whereKey($data['quiz_id'])->exists())throw ValidationException::withMessages(['quiz_id'=>'Cuestionario no disponible.']);
        if(!empty($data['canva_url'])){
            $url=parse_url($data['canva_url']);if(!in_array(strtolower($url['host']??''),['canva.com','www.canva.com'],true)||!str_starts_with($url['path']??'','/design/'))throw ValidationException::withMessages(['canva_url'=>'Pega un enlace HTTPS de un diseño de Canva.']);
        }
        $slides=[];
        foreach($data['slides']??[] as $slide){
            $title=trim($slide['title']??'');$body=trim($slide['body']??'');$image=$slide['image']??null;
            if($title===''&&$body===''&&!$image)continue;
            if($image&&trim($slide['alt']??'')==='')throw ValidationException::withMessages(['slides'=>'Describe las imágenes para que sean accesibles.']);
            $slides[]=['title'=>$title,'body'=>$body,'notes'=>$slide['notes']??'','image'=>$image,'alt'=>$slide['alt']??'','theme'=>$slide['theme']??'purple'];
        }
        if(!$slides&&!$request->hasFile('pdf')&&(!$presentation?->pdf_path||$request->boolean('remove_pdf'))&&empty($data['canva_url']))throw ValidationException::withMessages(['slides'=>'Agrega una diapositiva, un PDF o un enlace de Canva.']);
        return ['title'=>$data['title'],'slides'=>$slides,'canva_url'=>$data['canva_url']??null,'quiz_id'=>$data['quiz_id']??null];
    }
}
