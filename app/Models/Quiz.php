<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    protected $fillable = ['user_id','title','description','time_limit_seconds','randomize_questions','randomize_answers','is_published','is_template','category','level','audience','tags','is_listed'];
    protected function casts(): array { return ['randomize_questions'=>'boolean','randomize_answers'=>'boolean','is_published'=>'boolean','is_template'=>'boolean','is_listed'=>'boolean']; }
    public const CATEGORIES = ['tecnologia'=>'Tecnología','programacion'=>'Programación','redes'=>'Redes','matematica'=>'Matemática','idiomas'=>'Idiomas','general'=>'Cultura general'];
    public const LEVELS = ['general'=>'Todos los niveles','basico'=>'Básico','intermedio'=>'Intermedio','avanzado'=>'Avanzado'];
    public const AUDIENCES = ['todos'=>'Todo público','escolar'=>'Escolar','superior'=>'Educación superior','docentes'=>'Docentes','social'=>'Social','empresas'=>'Empresas'];

    public function scopeAvailableTo($query, $user = null)
    {
        return $query->where('is_published', true)->whereHas('questions')
            ->where(function ($q) use ($user) {
                $q->where('is_template', true)->orWhere('is_listed', true);
                if ($user) {
                    $q->orWhere('user_id', $user->id);
                    if ($user->role === 'admin') $q->orWhereRaw('1 = 1');
                }
            });
    }

    public function favorites()
    {
        return $this->belongsToMany(User::class, 'quiz_favorites')->withTimestamps();
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function questions(): HasMany { return $this->hasMany(Question::class)->orderBy('position'); }
    public function rooms(): HasMany { return $this->hasMany(GameRoom::class); }
}
