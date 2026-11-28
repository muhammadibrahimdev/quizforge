<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\QuizRequest;
use App\Models\Quiz;
use Illuminate\Support\Facades\Gate;

class QuizController extends Controller
{
public function index()
{
    $quizzes = auth()->user()->quizzes()->withCount('questions')->latest()->get();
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

public function show(Quiz $quiz)
{
    Gate::authorize('view', $quiz);
    $quiz->load('questions.options');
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
}
