<?php

namespace App\Http\Controllers;


use App\Services\ResultsExport;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Support\Facades\Gate;
use App\Models\Answer;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\AttemptService;


class ResultController extends Controller
{


    public function publish(Request $request, Quiz $quiz, AttemptService $service)
    {
        Gate::authorize('update', $quiz);
        $service->sweep($quiz);

        if (!$quiz->hasEnded()) {
            return back()->withErrors(['publish' => 'End the quiz before publishing results, so nobody sees answers while others are still attempting.']);
        }

        $data = $request->validate(['mode' => ['required', 'in:score,review']]);

        $quiz->forceFill([
            'results_mode' => $data['mode'],
            'results_published_at' => $quiz->results_published_at ?? now(),
        ])->save();

        return back()->with('status', $data['mode'] === 'review'
            ? 'Results published. Students can see their score and review their answers.'
            : 'Results published. Students can see their score.');
    }

    public function hide(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        $quiz->forceFill(['results_published_at' => null, 'results_mode' => null])->save();

        return back()->with('status', 'Results hidden. Students see the "results coming" message again.');
    }

    /** JSON for the live lobby, polled every few seconds */
    public function live(Quiz $quiz, AttemptService $service)
    {
        Gate::authorize('view', $quiz);
        $service->sweep($quiz);

        $rows = $quiz->attempts()
            ->withCount('answers')
            ->orderBy('created_at')
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->student_name,
                'roll' => $a->roll_no,
                'status' => $a->status,
                'answered' => $a->answers_count,
                'violations' => $a->violation_count,
                'connected' => $a->status !== 'in_progress'
                    || ($a->last_seen_at && $a->last_seen_at->gt(now()->subSeconds(30))),
                'url' => route('results.show', $a),
            ]);

        return response()->json([
            'total' => $quiz->questions()->count(),
            'phase' => $quiz->phase(),
            'attempts' => $rows,
        ]);
    }

    public function export(Quiz $quiz, ResultsExport $export, AttemptService $service)
    {
        Gate::authorize('view', $quiz);
        $service->sweep($quiz);

        $spreadsheet = $export->build($quiz);
        $name = (Str::slug($quiz->title) ?: 'quiz') . '-results.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
    public function override(Request $request, Answer $answer)
    {
        $attempt = $answer->attempt;
        Gate::authorize('update', $attempt->quiz);

        abort_unless($answer->question->type === 'short' && $attempt->isFinished(), 404);

        $max = $answer->question->marks;
        $data = $request->validate(['marks' => ['required', 'numeric', 'min:0', 'max:' . $max]]);
        $marks = round(((float) $data['marks']) * 2) / 2;

        $answer->forceFill([
            'marks_awarded' => $marks,
            'is_correct' => $marks >= $max,
            'grading_status' => 'graded',
            'ai_feedback' => 'Marked by teacher.',
        ])->save();

        $attempt->forceFill(['score' => $attempt->answers()->sum('marks_awarded')])->save();

        return back()->with('status', 'Marks updated.');
    }

    /** Students type their own names, so stop a cell starting with = + - @ from running as an Excel formula. */

    public function index(Quiz $quiz, AttemptService $service)
    {
        Gate::authorize('view', $quiz);
        $service->sweep($quiz);

        $attempts = $quiz->attempts()
            ->withCount(['answers as pending_count' => fn($q) => $q->where('grading_status', 'pending')])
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
            ->whereHas('answers', fn($q) => $q->where('grading_status', 'pending'))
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