<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AttemptQuestion;
use App\Services\AttemptService;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    public function __construct(private AttemptService $service)
    {
    }

    public function show(Attempt $attempt)
    {
        $attempt->load('quiz');

        if ($attempt->isFinished()) {
            return redirect()->route('attempt.finished', $attempt);
        }

        if (! $attempt->started_at && ! $attempt->quiz->started_at) {
            return redirect()->route('attempt.lobby', $attempt);
        }

        $this->service->begin($attempt);
        $attempt->refresh();

        if ($attempt->remainingSeconds() <= 0) {
            $this->service->finalize($attempt, 'auto_submitted');
            return redirect()->route('attempt.finished', $attempt);
        }

        $current = $this->currentQuestion($attempt);
        if (! $current) {
            $this->service->finalize($attempt);
            return redirect()->route('attempt.finished', $attempt);
        }

        $question = $current->question()->with('options')->first();

        $options = collect();
        if ($question->type !== 'short') {
            $byId = $question->options->keyBy('id');
            $options = collect($current->option_order)->map(fn ($id) => $byId->get($id))->filter();
        }

        $total = $attempt->attemptQuestions()->count();
        $number = $attempt->answers()->count() + 1;

        return view('attempt.show', compact('attempt', 'question', 'options', 'total', 'number'));
    }

    public function answer(Request $request, Attempt $attempt)
    {
        $attempt->load('quiz');

        if ($attempt->isFinished() || ! $attempt->started_at) {
            return redirect()->route('attempt.quiz', $attempt);
        }

        if ($attempt->remainingSeconds() <= 0) {
            $this->service->finalize($attempt, 'auto_submitted');
            return redirect()->route('attempt.finished', $attempt);
        }

        $request->validate(['question_id' => ['required', 'integer']]);

        // Only the current question can be answered: no skipping ahead, no going back.
        $current = $this->currentQuestion($attempt);
        if (! $current || $current->question_id !== (int) $request->question_id) {
            return redirect()->route('attempt.quiz', $attempt);
        }

        $question = $current->question()->firstOrFail();
        $values = [];

        if ($question->type === 'short') {
            $request->validate(['text_answer' => ['required', 'string', 'max:2000']]);
            $values['text_answer'] = trim($request->text_answer);
        } else {
            $request->validate(['option_id' => ['required', 'integer']]);
            abort_unless(in_array((int) $request->option_id, $current->option_order ?? [], true), 422);
            $values['option_id'] = (int) $request->option_id;
        }

        $attempt->answers()->firstOrCreate(['question_id' => $question->id], $values);

        return redirect()->route('attempt.quiz', $attempt);
    }

    public function leave(Attempt $attempt)
    {
        $this->service->finalize($attempt);

        return redirect()->route('attempt.finished', $attempt);
    }

    public function finished(Attempt $attempt)
    {
        if (! $attempt->isFinished()) {
            return redirect()->route('attempt.quiz', $attempt);
        }

        $attempt->load('quiz');

        return view('attempt.finished', compact('attempt'));
    }

    private function currentQuestion(Attempt $attempt): ?AttemptQuestion
    {
        $answered = $attempt->answers()->pluck('question_id');

        return $attempt->attemptQuestions()->whereNotIn('question_id', $answered)->first();
    }
}