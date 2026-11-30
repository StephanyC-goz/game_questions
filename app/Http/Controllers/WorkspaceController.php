<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController
{
    private function available()
    {
        return Quiz::query()->where('is_published', true)->whereHas('questions')
            ->where(function ($query) {
                $query->where('is_template', true);
                if (auth()->check()) {
                    $query->orWhere('user_id', auth()->id());
                    if (auth()->user()->role === 'admin') $query->orWhereRaw('1 = 1');
                }
            });
    }

    public function index(Request $request, string $section): View
    {
        abort_unless(in_array($section, ['discover','learn','present','make'], true), 404);
        $search = trim((string) $request->input('q', ''));
        $search = mb_substr($search, 0, 100);
        $query = $this->available()->withCount('questions');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%');
            });
        }
        $quizzes = $section === 'make' ? null : $query->latest()->paginate(12)->withQueryString();
        return view('workspace.index', compact('section','quizzes','search'));
    }

    public function practice(Quiz $quiz): View
    {
        $quiz = $this->available()->whereKey($quiz->id)->with('questions.options')->firstOrFail();
        $questions = $quiz->questions->map(function ($question) {
            return [
                'text' => $question->question_text,
                'type' => $question->question_type,
                'explanation' => $question->explanation,
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id, 'text' => $option->option_text, 'correct' => (bool) $option->is_correct,
                ])->values()->all(),
            ];
        })->values()->all();
        return view('workspace.practice', compact('quiz','questions'));
    }
}
