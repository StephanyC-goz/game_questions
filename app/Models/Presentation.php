<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Presentation extends Model {
    protected $fillable=['user_id','title','slides','pdf_path','canva_url','quiz_id'];
    protected $casts=['slides'=>'array'];
    public function quiz(){return $this->belongsTo(Quiz::class);}
}
