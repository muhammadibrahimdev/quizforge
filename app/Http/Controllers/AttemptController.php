<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\AttemptQuestion;
use App\Services\AttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    private const GRACE_SECONDS = 3;
    private const MINORS_PER_VIOLATION = 3;

    public function __construct(private AttemptService $service)
    {
    }




    public function show(Attempt $attempt)
    {
        $attempt->load('quiz');

        if ($attempt->isFinished()) {
            return redirect()->route('attempt.finished', $attempt);
        }

        if (!$attempt->started_at) {
            if ($attempt->quiz->hasEnded()) {
                $this->service->markMissed($attempt);

                return redirect()->route('attempt.finished', $attempt);
            }

            if (!$attempt->quiz->started_at) {
                return redirect()->route('attempt.lobby', $attempt);
            }
        }

        $this->service->begin($attempt);
        $attempt->refresh();
        $attempt->forceFill(['last_seen_at' => now()])->save();

        $state = $this->state($attempt);
        if ($state['finished']) {
            return redirect()->route('attempt.finished', $attempt);
        }

        $config = [
            'state' => $state,
            'policy' => $attempt->quiz->violation_policy,
            'pendingAway' => $attempt->away_since !== null,
            'csrf' => csrf_token(),
            'urls' => [
                'answer' => route('attempt.answer', $attempt),
                'away' => route('attempt.away', $attempt),
                'back' => route('attempt.back', $attempt),
                'ping' => route('attempt.ping', $attempt),
            ],
        ];

        return view('attempt.show', compact('attempt', 'config'));
    }

    /** Heartbeat: tells the server this student is still here, and tells the student if the quiz is over. */
    public function ping(Attempt $attempt): JsonResponse
    {
        $attempt->load('quiz');

        if (!$attempt->isFinished() && $attempt->started_at && $attempt->remainingSeconds() <= 0) {
            $this->service->finalize($attempt, 'auto_submitted');
            $attempt->refresh();
        }

        if ($attempt->isFinished()) {
            return response()->json(['finished' => true, 'redirect' => route('attempt.finished', $attempt)]);
        }

        $attempt->forceFill(['last_seen_at' => now()])->save();

        return response()->json(['ok' => true]);
    }



    public function answer(Request $request, Attempt $attempt): JsonResponse
    {
        $attempt->load('quiz');

        if ($attempt->isFinished() || !$attempt->started_at) {
            return $this->stateResponse($attempt);
        }

        if ($attempt->remainingSeconds() > 0) {
            $request->validate(['question_id' => ['required', 'integer']]);

            // Only the current question can be answered: no skipping ahead, no going back.
            $current = $this->currentQuestion($attempt);

            if ($current && $current->question_id === (int) $request->question_id) {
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
            }
        }

        return $this->stateResponse($attempt);
    }

    /** The student left the quiz screen (tab, fullscreen or focus). The server notes the time. */
    public function away(Attempt $attempt)
    {
        if (!$attempt->isFinished() && !$attempt->away_since) {
            $attempt->forceFill(['away_since' => now()])->save();
        }

        return response()->noContent();
    }

    /** The student came back. The server measures how long they were away and decides. */
    public function back(Request $request, Attempt $attempt): JsonResponse
    {
        $attempt->load('quiz');

        if ($attempt->isFinished()) {
            return response()->json(['status' => 'finished', 'redirect' => route('attempt.finished', $attempt)]);
        }

        if (!$attempt->away_since) {
            return response()->json(['status' => 'ok']);
        }

        $seconds = (int) abs($attempt->away_since->diffInSeconds(now()));
        $attempt->forceFill(['away_since' => null])->save();

        $reason = in_array($request->input('reason'), ['tab_hidden', 'fullscreen_exit', 'focus_lost'], true)
            ? $request->input('reason')
            : 'unknown';

        $severity = $seconds > self::GRACE_SECONDS ? 'major' : 'minor';

        $attempt->violations()->create([
            'reason' => $reason,
            'severity' => $severity,
            'duration_seconds' => $seconds,
            'occurred_at' => now(),
        ]);

        if ($severity === 'minor') {
            $minors = $attempt->violations()->where('severity', 'minor')->count();

            if ($minors % self::MINORS_PER_VIOLATION !== 0) {
                return response()->json(['status' => 'minor']);
            }
            // every 3rd short absence counts as a real violation
        }

        $attempt->increment('violation_count');

        $limit = $attempt->quiz->violation_policy === 'strict' ? 1 : 2;

        if ($attempt->violation_count >= $limit) {
            $this->service->finalize($attempt, 'auto_submitted');

            return response()->json(['status' => 'submitted', 'redirect' => route('attempt.finished', $attempt)]);
        }

        return response()->json(['status' => 'warning', 'violations' => $attempt->violation_count]);
    }

    public function leave(Attempt $attempt)
    {
        $this->service->finalize($attempt);

        return redirect()->route('attempt.finished', $attempt);
    }

    public function finished(Attempt $attempt)
    {
        if (!$attempt->isFinished()) {
            return redirect()->route('attempt.quiz', $attempt);
        }

        $attempt->load('quiz');
        $quiz = $attempt->quiz;

        $published = $quiz->resultsPublished() && $attempt->status !== 'missed';
        $showReview = $published && $quiz->results_mode === 'review';

        $answers = collect();
        if ($showReview) {
            $attempt->load(['attemptQuestions.question.options', 'answers.option']);
            $answers = $attempt->answers->keyBy('question_id');
        }

        return view('attempt.finished', [
            'attempt' => $attempt,
            'published' => $published,
            'showReview' => $showReview,
            'answers' => $answers,
            'totalMarks' => $quiz->questions()->sum('marks'),
            'pendingCount' => $attempt->answers()->where('grading_status', 'pending')->count(),
        ]);
    }

    public function resultStatus(Attempt $attempt)
    {
        $attempt->load('quiz');

        return response()->json(['published' => $attempt->quiz->resultsPublished()]);
    }

    private function state(Attempt $attempt): array
    {
        if ($attempt->isFinished()) {
            return ['finished' => true];
        }

        if ($attempt->remainingSeconds() <= 0) {
            $this->service->finalize($attempt, 'auto_submitted');

            return ['finished' => true];
        }

        $current = $this->currentQuestion($attempt);

        if (!$current) {
            $this->service->finalize($attempt);

            return ['finished' => true];
        }

        $question = $current->question()->with('options')->first();

        $options = [];
        if ($question->type !== 'short') {
            $byId = $question->options->keyBy('id');
            $options = collect($current->option_order)
                ->map(fn($id) => $byId->get($id))
                ->filter()
                ->map(fn($o) => ['id' => $o->id, 'body' => $o->body])
                ->values()
                ->all();
        }

        return [
            'finished' => false,
            'question' => [
                'id' => $question->id,
                'type' => $question->type,
                'body' => $question->body,
                'marks' => $question->marks,
                'options' => $options,
            ],
            'number' => $attempt->answers()->count() + 1,
            'total' => $attempt->attemptQuestions()->count(),
            'remaining' => $attempt->remainingSeconds(),
        ];
    }

    private function stateResponse(Attempt $attempt): JsonResponse
    {
        $state = $this->state($attempt);

        if ($state['finished']) {
            return response()->json(['finished' => true, 'redirect' => route('attempt.finished', $attempt)]);
        }

        return response()->json($state);
    }

    private function currentQuestion(Attempt $attempt): ?AttemptQuestion
    {
        $answered = $attempt->answers()->pluck('question_id');

        return $attempt->attemptQuestions()->whereNotIn('question_id', $answered)->first();
    }
}