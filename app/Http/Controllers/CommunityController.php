<?php
namespace App\Http\Controllers;
use App\Models\Quiz;
use App\Models\GameRoom;
use App\Models\GameParticipant;
use App\Models\GameAnswer;
use App\Models\StudyLesson;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityController {
 public const AVATARS=['🎮','🚀','🦊','🐼','🐸','🐯','🦄','🐙','🤖','🐱','👾','🦉'];
 public function profile(Request $r){
  $id=$r->user()->id;$profile=DB::table('cojud_profiles')->where('user_id',$id)->first();
  $games=GameParticipant::where('user_id',$id)->whereHas('room',fn($q)=>$q->where('status','finished'));
  $played=(clone $games)->count();$score=(clone $games)->sum('score');
  $correct=GameAnswer::whereHas('participant',fn($q)=>$q->where('user_id',$id))->where('is_correct',true)->count();
  $created=Quiz::where('user_id',$id)->count();$completed=DB::table('study_progress')->where('user_id',$id)->where('percentage',100)->count();
  $xp=$correct*10+$completed*50+$created*20;$level=1+intdiv($xp,250);
  $history=DB::table('study_progress')->join('study_lessons','study_lessons.id','=','study_progress.study_lesson_id')->where('study_progress.user_id',$id)->where(fn($q)=>$q->whereNull('study_lessons.user_id')->orWhere('study_lessons.user_id',$id))->select('study_progress.*','study_lessons.title')->latest('study_progress.updated_at')->limit(15)->get();
  $favorites=Quiz::availableTo($r->user())->whereHas('favorites',fn($q)=>$q->where('users.id',$id))->withCount('questions')->latest()->limit(12)->get();
  return view('community.profile',compact('profile','played','score','correct','created','completed','xp','level','history','favorites'));
 }
 public function updateProfile(Request $r){
  $data=$r->validate(['avatar'=>['required',Rule::in(self::AVATARS)],'bio'=>['nullable','string','max:500']]);
  DB::table('cojud_profiles')->updateOrInsert(['user_id'=>$r->user()->id],$data+['updated_at'=>now(),'created_at'=>now()]);
  return back()->with('success','Perfil actualizado.');
 }
 private function catalog(Quiz $quiz):void {abort_unless(Quiz::whereKey($quiz->id)->where('is_published',true)->whereHas('questions')->where(fn($q)=>$q->where('is_listed',true)->orWhere('is_template',true))->exists(),404);}
 public function review(Request $r,Quiz $quiz){
  $this->catalog($quiz);$data=$r->validate(['rating'=>['required','integer','between:1,5'],'comment'=>['nullable','string','max:500']]);
  DB::table('quiz_reviews')->updateOrInsert(['user_id'=>$r->user()->id,'quiz_id'=>$quiz->id],$data+['updated_at'=>now(),'created_at'=>now()]);return back()->with('success','Valoración guardada.');
 }
 public function report(Request $r,Quiz $quiz){
  $this->catalog($quiz);$data=$r->validate(['reason'=>['required','string','min:5','max:500']]);
  DB::table('content_reports')->updateOrInsert(['user_id'=>$r->user()->id,'quiz_id'=>$quiz->id],$data+['status'=>'pending','updated_at'=>now(),'created_at'=>now()]);return back()->with('success','Reporte enviado a administración.');
 }
 public function admin(Request $r){
  abort_unless($r->user()->role==='admin',403);
  $counts=['Usuarios'=>User::count(),'Cuestionarios'=>Quiz::count(),'Salas activas'=>GameRoom::whereIn('status',['lobby','running'])->count(),'Lecciones'=>StudyLesson::count()];
  $reports=DB::table('content_reports')->join('quizzes','quizzes.id','=','content_reports.quiz_id')->join('users','users.id','=','content_reports.user_id')->where('content_reports.status','pending')->select('content_reports.*','quizzes.title','users.name')->latest('content_reports.id')->paginate(20);
  return view('community.admin',compact('counts','reports'));
 }
 public function moderate(Request $r,int $report){
  abort_unless($r->user()->role==='admin',403);$data=$r->validate(['action'=>['required','in:dismiss,unpublish']]);
  DB::transaction(function()use($report,$data){$row=DB::table('content_reports')->where('id',$report)->lockForUpdate()->first();abort_unless($row&&$row->status==='pending',404);if($data['action']==='unpublish')Quiz::whereKey($row->quiz_id)->update(['is_published'=>false,'is_listed'=>false]);DB::table('content_reports')->where('id',$report)->update(['status'=>$data['action']==='dismiss'?'dismissed':'resolved','updated_at'=>now()]);});
  return back()->with('success','Reporte revisado.');
 }
 public function progress(Request $r,StudyLesson $lesson){
  abort_unless(StudyLesson::visibleTo($r->user())->whereKey($lesson->id)->exists(),404);
  $data=$r->validate(['completed'=>['present','array','max:63'],'completed.*'=>['string','max:40'],'version'=>['required','integer']]);
  abort_unless((int)$data['version']===$lesson->updated_at->timestamp,409);
  $keys=['reading'];if($lesson->image_url)$keys[]='image';if($lesson->video_id)$keys[]='video';foreach($lesson->cards as $i=>$v)$keys[]='card-'.$i;foreach($lesson->exercises as $i=>$v)$keys[]='exercise-'.$i;
  $done=array_values(array_intersect($keys,array_unique($data['completed'])));$pct=(int)round(count($done)/count($keys)*100);
  DB::table('study_progress')->updateOrInsert(['user_id'=>$r->user()->id,'study_lesson_id'=>$lesson->id],['lesson_version'=>$data['version'],'completed'=>json_encode($done),'percentage'=>$pct,'updated_at'=>now(),'created_at'=>now()]);
  return response()->json(['percentage'=>$pct]);
 }
}
