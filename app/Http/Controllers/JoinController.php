<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Http\Request;

class JoinController extends Controller
{
    public function code()
    {
        return view('join.code');
    }

    public function goToCode(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:8']]);

        return redirect()->route('join.show', strtoupper(trim($data['code'])));
    }

    public function show(string $code)
    {
        $quiz = $this->findQuiz($code);

        if (! $quiz->isJoinable()) {
            return $this->closed($quiz);
        }

        return view('join.form', compact('quiz'));
    }

    public function store(Request $request, string $code)
    {
        $quiz = $this->findQuiz($code);

        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:100'],
            'roll_no'      => ['required', 'string', 'max:50'],
        ]);

        $roll = strtoupper(trim($data['roll_no']));
        $attempt = $quiz->attempts()->where('roll_no', $roll)->first();

        if ($attempt) {
            // same browser coming back (refresh/close): resume
            if (session("attempt_token_{$quiz->id}") === $attempt->token) {
                return redirect()->route('attempt.lobby', $attempt);
            }

            return back()->withErrors(['roll_no' => 'This roll number has already joined this quiz.'])->withInput();
        }

        if (! $quiz->isJoinable()) {
            return $this->closed($quiz);
        }

        $attempt = $quiz->attempts()->create([
            'student_name' => trim($data['student_name']),
            'roll_no'      => $roll,
        ]);

        session(["attempt_token_{$quiz->id}" => $attempt->token]);

        return redirect()->route('attempt.lobby', $attempt);
    }

    public function lobby(Attempt $attempt)
    {
        if ($attempt->started_at || $attempt->isFinished()) {
            return redirect()->route('attempt.quiz', $attempt);
        }

        $attempt->load('quiz');

        return view('join.lobby', compact('attempt'));
    }

    public function status(Attempt $attempt)
    {
        $attempt->load('quiz');

        return response()->json([
            'started' => $attempt->quiz->started_at !== null,
            'ended'   => $attempt->quiz->hasEnded(),
        ]);
    }

    private function findQuiz(string $code): Quiz
    {
        return Quiz::where('join_code', strtoupper($code))
            ->where('status', 'published')
            ->firstOrFail();
    }

    private function closed(Quiz $quiz)
    {
        return view('join.closed', [
            'quiz'   => $quiz,
            'reason' => $quiz->hasEnded() ? 'ended' : 'started',
        ]);
    }
}