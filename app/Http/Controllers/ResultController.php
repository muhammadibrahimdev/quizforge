<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Support\Facades\Gate;
use App\Models\Answer;
use App\Services\GradingService;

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

    public function grade(Quiz $quiz, GradingService $grader)
{
    Gate::authorize('update', $quiz);
    set_time_limit(300);

    $started = time();
    $done = 0;

    $attempts = $quiz->attempts()
        ->whereIn('status', ['submitted', 'auto_submitted'])
        ->whereHas('answers', fn ($q) => $q->where('grading_status', 'pending'))
        ->get();

    foreach ($attempts as $attempt) {
        if (time() - $started > 240) {
            break;
        }
        $done += $grader->gradeAttempt($attempt);
    }

    $left = Answer::whereIn('attempt_id', $quiz->attempts()->select('id'))
        ->where('grading_status', 'pending')->count();

    return back()->with('status', "{$done} answers graded. {$left} still pending.");
}
}