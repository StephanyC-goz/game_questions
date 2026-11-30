<?php
namespace App\Http\Controllers;
use App\Models\StudyLesson;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudyController
{
    public function index(Request $request) {
        $filters=$request->validate(['q'=>['nullable','string','max:100'],'subject'=>['nullable',Rule::in(array_keys(StudyLesson::SUBJECTS))],'mine'=>['nullable','in:1'],'format'=>['nullable','in:video,image,cards,exercises']]);
        $query=StudyLesson::visibleTo($request->user());
        $counts=(clone $query)->selectRaw('subject,count(*) as total')->groupBy('subject')->pluck('total','subject');
        $q=trim($filters['q']??'');
        if($q!=='') $query->where(fn($s)=>$s->where('title','like','%'.$q.'%')->orWhere('description','like','%'.$q.'%')->orWhere('notes','like','%'.$q.'%'));
        if(!empty($filters['subject'])) $query->where('subject',$filters['subject']);
        if(($filters['mine']??'')==='1') $query->whereNotNull('user_id')->where('user_id',$request->user()?->id);
        match($filters['format']??''){
            'video'=>$query->whereNotNull('video_id'),'image'=>$query->whereNotNull('image_url'),
            'cards'=>$query->whereJsonLength('cards','>',0),'exercises'=>$query->whereJsonLength('exercises','>',0),default=>null,
        };
        $lessons=$query->latest('id')->paginate(12)->withQueryString();
        $quizzes=Quiz::availableTo($request->user())->withCount('questions')->latest()->limit(8)->get();
        return view('study.index',compact('lessons','quizzes','counts','filters','q'));
    }
    public function show(Request $request, StudyLesson $lesson) {
        abort_unless($lesson->user_id===null || ($request->user() && (int)$lesson->user_id===(int)$request->user()->id),404);
        return view('study.show',compact('lesson'));
    }
    public function create() { return view('study.form',['lesson'=>new StudyLesson]); }
    public function edit(Request $request, StudyLesson $lesson) {
        $this->owner($request,$lesson);
        return view('study.form',compact('lesson'));
    }
    public function store(Request $request) {
        $lesson=StudyLesson::create($this->validated($request)+['user_id'=>$request->user()->id]);
        return redirect()->route('study.show',$lesson)->with('success','Material guardado.');
    }
    public function update(Request $request, StudyLesson $lesson) {
        $this->owner($request,$lesson); $lesson->update($this->validated($request));
        return redirect()->route('study.show',$lesson)->with('success','Material actualizado.');
    }
    public function destroy(Request $request, StudyLesson $lesson) {
        $this->owner($request,$lesson); $lesson->delete();
        return redirect()->route('study',['mine'=>1])->with('success','Material eliminado.');
    }
    private function owner(Request $request,StudyLesson $lesson): void {
        abort_unless($lesson->user_id!==null && (int)$lesson->user_id===(int)$request->user()->id,404);
    }
    private function validated(Request $request): array {
        $data=$request->validate([
            'title'=>['required','string','max:160'],'subject'=>['required',Rule::in(array_keys(StudyLesson::SUBJECTS))],
            'description'=>['nullable','string','max:500'],'notes'=>['required','string','max:30000'],
            'video_url'=>['nullable','string','max:2048'],'video_credit'=>['nullable','string','max:160'],
            'image_url'=>['nullable','url:https','max:2048'],'image_alt'=>['required_with:image_url','nullable','string','max:250'],
            'cards'=>['nullable','array','max:30'],'cards.*.front'=>['nullable','string','max:500'],'cards.*.back'=>['nullable','string','max:2000'],
            'exercises'=>['nullable','array','max:30'],'exercises.*.prompt'=>['nullable','string','max:1000'],'exercises.*.answer'=>['nullable','string','max:300'],'exercises.*.solution'=>['nullable','string','max:3000'],
        ]);
        $video=$data['video_url']??null; $id=null;
        if($video) {
            $url=parse_url($video); $host=strtolower($url['host']??''); $path=$url['path']??'';
            if(($url['scheme']??'')==='https'){
                if($host==='youtu.be') $id=trim($path,'/');
                elseif(in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)){
                    parse_str($url['query']??'',$params);
                    if($path==='/watch') $id=$params['v']??null;
                    elseif(preg_match('~^/(?:shorts|embed)/([A-Za-z0-9_-]{11})$~',$path,$m)) $id=$m[1];
                }
            }
            if(!is_string($id)||!preg_match('/^[A-Za-z0-9_-]{11}$/D',$id)) throw ValidationException::withMessages(['video_url'=>'Usa un enlace HTTPS válido de YouTube.']);
        }
        $data['video_id']=$id; unset($data['video_url']);
        foreach(['cards'=>['front','back'],'exercises'=>['prompt','answer','solution']] as $type=>$fields){
            $clean=[];
            foreach($data[$type]??[] as $row){
                $values=[]; foreach($fields as $field) $values[$field]=trim($row[$field]??'');
                if(!array_filter($values,fn($v)=>$v!=='')) continue;
                if(in_array('',$values,true)) throw ValidationException::withMessages([$type=>'Completa todos los campos de cada fila o déjala vacía.']);
                $clean[]=$values;
            }
            $data[$type]=$clean;
        }
        return $data;
    }
}
