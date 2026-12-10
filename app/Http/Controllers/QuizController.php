<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\QuizRequest;
use App\Models\Quiz;
use Illuminate\Support\Facades\Gate;
use App\Services\AttemptService;

class QuizController extends Controller
{


    public function start(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        if ($quiz->status !== 'published') {
            return back()->withErrors(['publish' => 'Publish the quiz before starting it.']);
        }

        if ($quiz->started_at || $quiz->ended_at) {
            return back()->withErrors(['publish' => 'This quiz was already started. Use "Start over" to run it again.']);
        }

        $quiz->started_at = now();
        $quiz->save();

        return back()->with('status', 'Quiz started. Students in the lobby will move in.');
    }

    public function reset(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        foreach ($quiz->attempts as $attempt) {
            $attempt->answers()->delete();
            $attempt->attemptQuestions()->delete();
            $attempt->violations()->delete();
            $attempt->delete();
        }

        $quiz->started_at = null;
        $quiz->ended_at = null;
        $quiz->results_published_at = null;
        $quiz->results_mode = null;
        $quiz->save();

        return back()->with('status', 'Quiz reset. All student attempts were deleted.');
    }
    public function publish(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        if ($quiz->questions()->count() === 0) {
            return back()->withErrors(['publish' => 'Add at least one question before publishing.']);
        }

        $quiz->join_code ??= Quiz::generateJoinCode(); // for quizzes made before this step
        $quiz->status = 'published';
        $quiz->save();

        return back()->with('status', 'Quiz published.');
    }

    public function unpublish(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        $quiz->update(['status' => 'draft']);

        return back()->with('status', 'Quiz moved back to draft.');
    }

    public function index()
    {
        $quizzes = auth()->user()->quizzes()->withCount(['questions', 'attempts'])->latest()->get();
        return view('quizzes.index', compact('quizzes'));
    }

    public function create()
    {
        return view('quizzes.create');
    }

    public function store(QuizRequest $request)
    {
        $quiz = $request->user()->quizzes()->create($request->validated());
        return redirect()->route('quizzes.show', $quiz)->with('status', 'Quiz created.');
    }

    public function show(Quiz $quiz, AttemptService $attempts)
    {
        Gate::authorize('view', $quiz);

        $attempts->sweep($quiz);
        $quiz->load('questions.options', 'attempts');

        return view('quizzes.show', compact('quiz'));
    }

    public function edit(Quiz $quiz)
    {
        Gate::authorize('update', $quiz);
        return view('quizzes.edit', compact('quiz'));
    }

    public function update(QuizRequest $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);
        $quiz->update($request->validated());
        return redirect()->route('quizzes.show', $quiz)->with('status', 'Quiz updated.');
    }

    public function destroy(Quiz $quiz)
    {
        Gate::authorize('delete', $quiz);
        $quiz->delete();
        return redirect()->route('quizzes.index')->with('status', 'Quiz deleted.');
    }


    public function end(Quiz $quiz, AttemptService $attempts)
    {
        Gate::authorize('update', $quiz);

        $attempts->endNow($quiz);

        return back()->with('status', 'Quiz ended. Everyone still attempting was submitted and the link is now closed.');
    }
}
