<?php
namespace App\Http\Controllers;
use App\Models\Quiz;
use App\Models\GameAnswer;
use App\Models\GameParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class StudentController {
 public const ITEMS=['sky'=>['Marco cielo',50,'#00A8E8'],'pink'=>['Marco rosa',75,'#F72585'],'gold'=>['Marco campeón',150,'#FFD166'],'mint'=>['Marco menta',100,'#06D6A0']];
 private function missions(int $id):array {
  $day=now()->startOfDay();$end=$day->copy()->addDay();
  return [
   'play'=>['Finaliza una partida',GameParticipant::where('user_id',$id)->whereHas('room',fn($q)=>$q->where('status','finished')->where('updated_at','>=',$day)->where('updated_at','<',$end))->count(),1,50],
   'correct'=>['Consigue diez aciertos',GameAnswer::whereHas('participant',fn($q)=>$q->where('user_id',$id))->where('is_correct',true)->where('answered_at','>=',$day)->where('answered_at','<',$end)->count(),10,100],
   'create'=>['Crea un cuestionario',Quiz::where('user_id',$id)->where('created_at','>=',$day)->where('created_at','<',$end)->whereHas('questions')->count(),1,75],
  ];
 }
 public function rewards(Request $r){
  $id=$r->user()->id;$missions=$this->missions($id);$coins=DB::table('cojud_wallets')->where('user_id',$id)->value('coins')??0;
  $equipped=DB::table('cojud_wallets')->where('user_id',$id)->value('equipped');
  $claimed=DB::table('cojud_claims')->where('user_id',$id)->where('day',now()->toDateString())->pluck('mission')->all();
  $owned=DB::table('cojud_items')->where('user_id',$id)->pluck('item')->all();return view('student.rewards',compact('missions','coins','claimed','owned','equipped'));
 }
 public function claim(Request $r,string $mission){
  $id=$r->user()->id;$m=$this->missions($id)[$mission]??null;abort_unless($m&&$m[1]>=$m[2],422,'Misión incompleta.');
  DB::transaction(function()use($id,$mission,$m){
   DB::table('cojud_wallets')->insertOrIgnore(['user_id'=>$id,'coins'=>0]);
   DB::table('cojud_wallets')->where('user_id',$id)->lockForUpdate()->first();
   $added=DB::table('cojud_claims')->insertOrIgnore(['user_id'=>$id,'day'=>now()->toDateString(),'mission'=>$mission]);
   if($added)DB::table('cojud_wallets')->where('user_id',$id)->increment('coins',$m[3]);
  });return back()->with('success','Recompensa revisada.');
 }
 public function buy(Request $r,string $item){
  $id=$r->user()->id;$product=self::ITEMS[$item]??null;abort_unless($product,404);
  DB::transaction(function()use($id,$item,$product){
   DB::table('cojud_wallets')->insertOrIgnore(['user_id'=>$id,'coins'=>0]);
   $wallet=DB::table('cojud_wallets')->where('user_id',$id)->lockForUpdate()->first();
   if(DB::table('cojud_items')->where(['user_id'=>$id,'item'=>$item])->exists())return;
   if($wallet->coins<$product[1])throw \Illuminate\Validation\ValidationException::withMessages(['coins'=>'No tienes suficientes monedas.']);
   DB::table('cojud_wallets')->where('user_id',$id)->decrement('coins',$product[1]);
   DB::table('cojud_items')->insert(['user_id'=>$id,'item'=>$item]);
  });return back()->with('success','Marco desbloqueado.');
 }
 public function equip(Request $r,string $item){
  $id=$r->user()->id;abort_unless(isset(self::ITEMS[$item])&&DB::table('cojud_items')->where(['user_id'=>$id,'item'=>$item])->exists(),403);
  DB::table('cojud_wallets')->where('user_id',$id)->update(['equipped'=>$item]);return back()->with('success','Marco equipado.');
 }
 public function classes(Request $r){
  $id=$r->user()->id;$classes=DB::table('cojud_classes')->where('user_id',$id)->orWhereIn('id',DB::table('cojud_class_members')->where('user_id',$id)->select('class_id'))->get();
  return view('student.classes',compact('classes'));
 }
 public function createClass(Request $r){
  $d=$r->validate(['name'=>['required','string','max:100']]);$id=DB::table('cojud_classes')->insertGetId(['user_id'=>$r->user()->id,'name'=>$d['name'],'code'=>Str::random(20),'created_at'=>now(),'updated_at'=>now()]);return redirect()->route('student.class',$id);
 }
 public function joinClass(Request $r){
  $d=$r->validate(['code'=>['required','string','size:20']]);$c=DB::table('cojud_classes')->where('code',$d['code'])->first();abort_unless($c,404);
  if((int)$c->user_id!==(int)$r->user()->id)DB::table('cojud_class_members')->insertOrIgnore(['class_id'=>$c->id,'user_id'=>$r->user()->id]);return redirect()->route('student.class',$c->id);
 }
 private function classroom(Request $r,int $id){
  $c=DB::table('cojud_classes')->where('id',$id)->first();abort_unless($c,404);
  abort_unless((int)$c->user_id===(int)$r->user()->id||DB::table('cojud_class_members')->where(['class_id'=>$id,'user_id'=>$r->user()->id])->exists(),404);return $c;
 }
 public function showClass(Request $r,int $id){
  $class=$this->classroom($r,$id);$owner=(int)$class->user_id===(int)$r->user()->id;
  $available=Quiz::query()->where('is_published',true)->whereHas('questions')->where(fn($q)=>$q->where('is_listed',true)->orWhere('is_template',true));
  $assignments=DB::table('cojud_assignments')->where('class_id',$id)->whereIn('quiz_id',(clone $available)->select('id'))->orderBy('due')->get();
  $quizzes=$owner?$available->orderBy('title')->get():collect();$members=DB::table('cojud_class_members')->where('class_id',$id)->join('users','users.id','=','cojud_class_members.user_id')->pluck('users.name');
  return view('student.class',compact('class','owner','assignments','quizzes','members'));
 }
 public function assign(Request $r,int $id){
  $c=$this->classroom($r,$id);abort_unless((int)$c->user_id===(int)$r->user()->id,403);
  $d=$r->validate(['title'=>['required','string','max:160'],'quiz_id'=>['required','integer'],'due'=>['nullable','date_format:Y-m-d']]);
  abort_unless(Quiz::whereKey($d['quiz_id'])->where('is_published',true)->whereHas('questions')->where(fn($q)=>$q->where('is_listed',true)->orWhere('is_template',true))->exists(),422);
  DB::table('cojud_assignments')->insert($d+['class_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);return back()->with('success','Actividad asignada.');
 }
 public function tools(Request $r){
  $notes=$r->user()?DB::table('cojud_notes')->where('user_id',$r->user()->id)->value('body'):null;
  $errors=$r->user()?GameAnswer::whereHas('participant',fn($q)=>$q->where('user_id',$r->user()->id))->where('is_correct',false)->whereHas('room',fn($q)=>$q->where('status','finished'))->with('question.options')->latest('answered_at')->limit(20)->get():collect();
  return view('student.tools',compact('notes','errors'));
 }
 public function notes(Request $r){
  $d=$r->validate(['body'=>['nullable','string','max:30000']]);DB::table('cojud_notes')->updateOrInsert(['user_id'=>$r->user()->id],['body'=>$d['body']??'','updated_at'=>now(),'created_at'=>now()]);return back()->with('success','Apuntes guardados.');
 }
 public function tutor(Request $r){
  $d=$r->validate(['prompt'=>['required','string','max:3000'],'consent'=>['accepted']]);
  if(!config('cojud.openai_key'))return back()->withErrors(['prompt'=>'Configura OPENAI_API_KEY en el servidor.']);
  try{$res=Http::withToken(config('cojud.openai_key'))->timeout(45)->post('https://api.openai.com/v1/responses',['model'=>config('cojud.openai_model'),'store'=>false,'max_output_tokens'=>900,'instructions'=>'Tutor educativo en español. Explica paso a paso, reconoce incertidumbre, ofrece un ejercicio breve, no solicites datos personales.','input'=>$d['prompt']]);
   $answer=collect($res->json('output',[]))->flatMap(fn($o)=>$o['content']??[])->firstWhere('type','output_text')['text']??null;
   if(!$res->successful()||!$answer)throw new \RuntimeException();return back()->with('tutor_answer',$answer);
  }catch(\Throwable $e){return back()->withErrors(['prompt'=>'No se pudo consultar el tutor. Comprueba conexión y configuración.']);}
 }
}