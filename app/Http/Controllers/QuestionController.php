<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\QuestionRequest;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function create(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);
        return view('questions.create', compact('quiz'));
    }

    public function store(QuestionRequest $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        DB::transaction(function () use ($request, $quiz) {
            $question = $quiz->questions()->create([
                'type' => $request->type,
                'body' => $request->body,
                'marks' => $request->marks,
                'position' => ($quiz->questions()->reorder()->max('position') ?? 0) + 1,
                'model_answer' => $request->type === 'short' ? $request->model_answer : null,
                'keywords' => $request->type === 'short' ? $this->parseKeywords($request->keywords) : null,
                'explanation' => $request->explanation,
            ]);
            $this->saveOptions($question, $request);
        });

        return redirect()->route('quizzes.show', $quiz)->with('status', 'Question added.');
    }

    public function edit(Question $question)
    {
        Gate::authorize('update', $question->quiz);
        $question->load('options');
        return view('questions.edit', compact('question'));
    }

    public function update(QuestionRequest $request, Question $question)
    {
        Gate::authorize('update', $question->quiz);

        DB::transaction(function () use ($request, $question) {
            $question->update([
                'type' => $request->type,
                'body' => $request->body,
                'marks' => $request->marks,
                'model_answer' => $request->type === 'short' ? $request->model_answer : null,
                'keywords' => $request->type === 'short' ? $this->parseKeywords($request->keywords) : null,
                'explanation' => $request->explanation,
            ]);
            $this->saveOptions($question, $request);
        });

        return redirect()->route('quizzes.show', $question->quiz)->with('status', 'Question updated.');
    }

    public function destroy(Question $question)
    {
        Gate::authorize('update', $question->quiz);
        $quiz = $question->quiz;
        $question->delete();
        return redirect()->route('quizzes.show', $quiz)->with('status', 'Question deleted.');
    }

    private function parseKeywords(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $text ?? ''))));
    }

    private function saveOptions(Question $question, QuestionRequest $request): void
    {
        $question->options()->delete();

        if ($request->type === 'mcq') {
            foreach ($request->options as $i => $text) {
                $question->options()->create([
                    'body' => $text,
                    'is_correct' => $i === (int) $request->correct,
                    'position' => $i,
                ]);
            }
        } elseif ($request->type === 'true_false') {
            foreach (['true' => 'True', 'false' => 'False'] as $value => $label) {
                $question->options()->create([
                    'body' => $label,
                    'is_correct' => $value === $request->tf_answer,
                    'position' => $value === 'true' ? 0 : 1,
                ]);
            }
        }
    }
}
