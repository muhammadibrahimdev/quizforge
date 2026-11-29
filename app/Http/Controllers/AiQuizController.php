<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Services\QuizGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class AiQuizController extends Controller
{
    public function store(Request $request, Quiz $quiz, QuizGeneratorService $generator)
    {
        Gate::authorize('update', $quiz);

        if ($quiz->status !== 'draft') {
            return back()->withErrors(['ai' => 'Move the quiz back to draft before adding AI questions.']);
        }

        $data = $request->validate([
            'instructions' => ['required', 'string', 'min:10', 'max:3000'],
            'count' => ['required', 'integer', 'min:1', 'max:30'],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['in:mcq,true_false,short'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
        ]);

        try {
            $added = $generator->generate(
                $quiz,
                $data['instructions'],
                (int) $data['count'],
                $data['types'],
                $data['difficulty']
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['ai' => $e->getMessage()])->withInput();
        }

        $message = $added < (int) $data['count']
            ? "{$added} of {$data['count']} questions added (the AI hit a limit). Click Generate again for the rest."
            : "{$added} AI questions added. Review them below before publishing.";

        return redirect()->route('quizzes.show', $quiz)->with('status', $message);
    }
}