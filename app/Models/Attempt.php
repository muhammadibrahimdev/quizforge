<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attempt extends Model
{
    protected $fillable = ['student_name', 'roll_no'];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'away_since' => 'datetime',
        'last_seen_at' => 'datetime'
    ];


    /** True when the quiz was submitted because the student left the screen too often. */
    public function endedByViolation(): bool
    {
        if ($this->status !== 'auto_submitted') {
            return false;
        }

        // same limits the quiz screen uses: strict ends at 1, warn-once ends at 2
        $limit = $this->quiz->violation_policy === 'strict' ? 1 : 2;

        return $this->violation_count >= $limit;
    }

    /** submitted | violation | teacher_ended | time_up | missed */
    public function endReason(): string
    {
        if ($this->status === 'missed') {
            return 'missed';
        }

        if ($this->endedByViolation()) {
            return 'violation';
        }

        if ($this->status === 'auto_submitted') {
            $endedAt = $this->quiz->ended_at;

            if ($endedAt && $this->submitted_at && $this->submitted_at->gte($endedAt->copy()->subSeconds(2))) {
                return 'teacher_ended';
            }

            return 'time_up';
        }

        return 'submitted';
    }

    public function violations()
    {
        return $this->hasMany(Violation::class);
    }
    public function attemptQuestions()
    {
        return $this->hasMany(AttemptQuestion::class)->orderBy('position');
    }
    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['submitted', 'auto_submitted', 'missed']);
    }

    public function deadline()
    {
        return $this->started_at?->copy()->addMinutes($this->quiz->duration_minutes);
    }

    public function remainingSeconds(): int
    {
        if (!$this->started_at) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->deadline(), false));
    }

    protected static function booted(): void
    {
        static::creating(function (Attempt $attempt) {
            $attempt->token = \Illuminate\Support\Str::random(40);
        });
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}
