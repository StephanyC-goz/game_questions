<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class DiscoverController
{
    private function catalog()
    {
        return Quiz::query()->where('is_published', true)->whereHas('questions')
            ->where(fn ($q) => $q->where('is_template', true)->orWhere('is_listed', true));
    }

    private function cards($query)
    {
        return $query->with('user:id,name')->withCount('questions')
            ->withCount(['rooms as plays_count' => fn ($q) => $q->where('status','finished')]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q'=>['nullable','string','max:100'],
            'category'=>['nullable',\Illuminate\Validation\Rule::in(array_keys(Quiz::CATEGORIES))],
            'level'=>['nullable',\Illuminate\Validation\Rule::in(array_keys(Quiz::LEVELS))],
            'audience'=>['nullable',\Illuminate\Validation\Rule::in(array_keys(Quiz::AUDIENCES))],
            'length'=>['nullable','in:short,medium,long'],
            'sort'=>['nullable','in:popular,recent,title,questions'],
            'saved'=>['nullable','in:1'],
        ]);
        $search=trim($filters['q'] ?? '');
        $categoryCounts=$this->catalog()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total','category');
        $audienceCounts=$this->catalog()->selectRaw('audience, count(*) as total')->groupBy('audience')->pluck('total','audience');
        $savedIds=auth()->check() ? DB::table('quiz_favorites')->where('user_id',auth()->id())->pluck('quiz_id')->all() : [];
        $filtered=$this->cards($this->catalog());
        if ($search!=='') {
            $term='%'.$search.'%';
            $categories=array_keys(array_filter(Quiz::CATEGORIES, fn ($label)=>str_contains(mb_strtolower($label),mb_strtolower($search))));
            $filtered->where(function ($q) use ($term,$categories) {
                $q->where('title','like',$term)->orWhere('description','like',$term)->orWhere('tags','like',$term)
                  ->orWhereIn('category',$categories)->orWhereHas('user',fn ($u)=>$u->where('name','like',$term))
                  ->orWhereHas('questions',fn ($p)=>$p->where('category','like',$term));
            });
        }
        foreach (['category','level','audience'] as $field) {
            if (!empty($filters[$field])) $filtered->where($field,$filters[$field]);
        }
        if (($filters['saved'] ?? '')==='1') $filtered->whereIn('id',$savedIds);
        if (($filters['length'] ?? '')==='short') $filtered->has('questions','<=',10);
        if (($filters['length'] ?? '')==='medium') $filtered->has('questions','>',10)->has('questions','<=',25);
        if (($filters['length'] ?? '')==='long') $filtered->has('questions','>',25);
        match ($filters['sort'] ?? 'recent') {
            'popular'=>$filtered->orderByDesc('plays_count')->orderByDesc('id'),
            'title'=>$filtered->orderBy('title')->orderBy('id'),
            'questions'=>$filtered->orderByDesc('questions_count')->orderByDesc('id'),
            default=>$filtered->latest('created_at')->orderByDesc('id'),
        };
        $hasFilters=$search!=='' || collect($filters)->except('q')->filter()->isNotEmpty();
        $quizzes=$filtered->paginate(12)->withQueryString();
        $featured=$hasFilters ? collect() : $this->cards($this->catalog())->orderByDesc('plays_count')->orderByDesc('created_at')->limit(4)->get();
        $popular=$hasFilters ? collect() : $this->cards($this->catalog())->whereHas('rooms',fn($q)=>$q->where('status','finished'))->orderByDesc('plays_count')->orderByDesc('id')->limit(4)->get();
        return view('discover.index',compact('filters','search','categoryCounts','audienceCounts','savedIds','hasFilters','quizzes','featured','popular'));
    }

    public function show(Quiz $quiz): View
    {
        $quiz=$this->cards($this->catalog())->whereKey($quiz->id)->firstOrFail();
        $topics=$quiz->questions()->reorder()->select('category')->distinct()->pluck('category');
        $savedIds=auth()->check() ? DB::table('quiz_favorites')->where('user_id',auth()->id())->pluck('quiz_id')->all() : [];
        return view('discover.show',compact('quiz','topics','savedIds'));
    }

    public function favorite(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz=$this->catalog()->whereKey($quiz->id)->firstOrFail();
        $data=$request->validate(['saved'=>['required','boolean']]);
        $keys=['user_id'=>$request->user()->id,'quiz_id'=>$quiz->id];
        if ($data['saved']) DB::table('quiz_favorites')->insertOrIgnore($keys+['created_at'=>now(),'updated_at'=>now()]);
        else DB::table('quiz_favorites')->where($keys)->delete();
        return back()->with('success',$data['saved'] ? 'Cuestionario guardado.' : 'Cuestionario retirado de favoritos.');
    }
}
