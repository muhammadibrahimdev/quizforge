<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GradeAttemptJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public int $attemptId)
    {
    }

    public function handle(\App\Services\GradingService $grader): void
    {
        $attempt = \App\Models\Attempt::find($this->attemptId);
        if (!$attempt) {
            return;
        }

        $grader->gradeAttempt($attempt);

        if ($attempt->answers()->where('grading_status', 'pending')->exists()) {
            $this->release(30); // AI was busy, try again in 30 seconds
        }
    }
}
