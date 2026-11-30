<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StudyLesson extends Model
{
    public const SUBJECTS=['matematica'=>'Matemática','ciencias'=>'Ciencias','idiomas'=>'Idiomas','geografia'=>'Geografía','historia'=>'Historia y sociedad','programacion'=>'Programación','redes'=>'Redes','tecnologia'=>'Tecnología','comunicacion'=>'Comunicación','arte'=>'Arte','otros'=>'Otros temas'];
    protected $fillable=['user_id','subject','title','description','notes','video_id','video_credit','image_url','image_alt','cards','exercises'];
    protected $casts=['cards'=>'array','exercises'=>'array'];
    public function scopeVisibleTo($query,$user=null) {
        return $query->where(function($q) use($user) {
            $q->whereNull('user_id');
            if($user) $q->orWhere('user_id',$user->id);
        });
    }
}
