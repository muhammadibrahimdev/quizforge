<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $quizzes = auth()->user()->quizzes()
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->get();

        return view('dashboard', [
            'recent'       => $quizzes->take(6),
            'quizCount'    => $quizzes->count(),
            'liveCount'    => $quizzes->filter(fn ($q) => in_array($q->phase(), ['lobby', 'running']))->count(),
            'studentCount' => $quizzes->sum('attempts_count'),
        ]);
    }
}