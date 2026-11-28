<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Support\Facades\Gate;

class ResultController extends Controller
{
    public function index(Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        $attempts = $quiz->attempts()
            ->withCount(['answers as pending_count' => fn ($q) => $q->where('grading_status', 'pending')])
            ->orderByDesc('score')
            ->get();

        $totalMarks = $quiz->questions()->sum('marks');

        return view('results.index', compact('quiz', 'attempts', 'totalMarks'));
    }

    public function show(Attempt $attempt)
    {
        $quiz = $attempt->quiz;
        Gate::authorize('view', $quiz);

        $attempt->load(['attemptQuestions.question.options', 'answers.option', 'violations']);

        $answers = $attempt->answers->keyBy('question_id');
        $totalMarks = $quiz->questions()->sum('marks');

        return view('results.show', compact('quiz', 'attempt', 'answers', 'totalMarks'));
    }
}