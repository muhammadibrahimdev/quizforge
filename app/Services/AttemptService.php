<?php

namespace App\Services;

use App\Models\Attempt;
use Illuminate\Support\Facades\DB;
use App\Models\Answer;
use App\Models\Quiz;

class AttemptService
{


    /** A student who joined but never started before the quiz was over. */
    public function markMissed(Attempt $attempt): void
    {
        $attempt->refresh();

        if ($attempt->started_at || $attempt->isFinished()) {
            return;
        }

        $attempt->forceFill(['status' => 'missed', 'submitted_at' => now(), 'score' => 0])->save();
    }

    /** Submit attempts whose time ran out. Called whenever the teacher's pages load. */
    public function sweep(Quiz $quiz): void
    {
        foreach ($quiz->attempts()->with('quiz')->where('status', 'in_progress')->get() as $attempt) {
            if ($attempt->remainingSeconds() <= 0) {
                $this->finalize($attempt, 'auto_submitted');
            }
        }

        if ($quiz->hasEnded()) {
            foreach ($quiz->attempts()->where('status', 'joined')->get() as $attempt) {
                $this->markMissed($attempt);
            }
        }
    }

    /** Teacher pressed "End quiz now". */
    public function endNow(Quiz $quiz): void
    {
        $quiz->ended_at = $quiz->ended_at ?? now();
        $quiz->save();

        foreach ($quiz->attempts()->with('quiz')->where('status', 'in_progress')->get() as $attempt) {
            $this->finalize($attempt, 'auto_submitted');
        }

        foreach ($quiz->attempts()->where('status', 'joined')->get() as $attempt) {
            $this->markMissed($attempt);
        }
    }


    
    /** Create this student's shuffled question order the first time they open the quiz. */
    public function begin(Attempt $attempt): void
    {
        if ($attempt->started_at) {
            return;
        }

        DB::transaction(function () use ($attempt) {
            $locked = Attempt::whereKey($attempt->id)->lockForUpdate()->first();
            if ($locked->started_at) {
                return;
            }

            $quiz = $locked->quiz()->with('questions.options')->first();
            $questions = $quiz->shuffle ? $quiz->questions->shuffle() : $quiz->questions;

            foreach ($questions->values() as $i => $q) {
                $order = null;
                if ($q->type === 'mcq') {
                    $ids = $q->options->pluck('id');
                    $order = ($quiz->shuffle ? $ids->shuffle() : $ids)->values()->all();
                } elseif ($q->type === 'true_false') {
                    $order = $q->options->pluck('id')->values()->all();
                }

                $locked->attemptQuestions()->create([
                    'question_id' => $q->id,
                    'position' => $i,
                    'option_order' => $order,
                ]);
            }

            $locked->forceFill(['started_at' => now(), 'status' => 'in_progress'])->save();
        });
    }

    /** End the attempt and mark MCQ / True-False. Short answers are marked in a later step. */
    public function finalize(Attempt $attempt, string $status = 'submitted'): void
    {
        $attempt->refresh();
        if ($attempt->isFinished()) {
            return;
        }

        DB::transaction(function () use ($attempt, $status) {
            $score = 0;

            foreach ($attempt->answers()->with(['question', 'option'])->get() as $answer) {
                if ($answer->question->type === 'short') {
                    [$marks, $gradingStatus, $correct] = $this->gradeShort($answer);
                } else {
                    $correct = (bool) $answer->option?->is_correct;
                    $marks = $correct ? $answer->question->marks : 0;
                    $gradingStatus = 'graded';
                }

                $answer->update([
                    'is_correct' => $correct,
                    'marks_awarded' => $marks,
                    'grading_status' => $gradingStatus,
                ]);

                $score += $marks ?? 0;
            }

            $attempt->forceFill([
                'status' => $status,
                'submitted_at' => now(),
                'score' => $score,
            ])->save();
        });

        if ($attempt->answers()->where('grading_status', 'pending')->exists()) {
            dispatch(new \App\Jobs\GradeAttemptJob($attempt->id))
                ->delay(now()->addSeconds(random_int(0, 20))); // spreads a class finishing together
        }
    }


    /** Cheap local check first. Returns [marks, grading_status, is_correct]. */
    private function gradeShort(Answer $answer): array
    {
        $question = $answer->question;

        $keywords = collect($question->keywords ?? [])
            ->map(fn($k) => $this->normalize($k))
            ->filter()
            ->values();

        if ($keywords->isEmpty()) {
            return [null, 'pending', null];   // nothing to compare with: needs AI
        }

        $text = ' ' . $this->normalize($answer->text_answer) . ' ';
        $matched = $keywords->filter(fn($k) => str_contains($text, $k))->count();

        if ($matched / $keywords->count() >= 0.6) {
            return [$question->marks, 'graded', true];
        }

        return [null, 'pending', null];       // unclear: goes to AI later
    }

    private function normalize(?string $text): string
    {
        $text = mb_strtolower($text ?? '');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}