<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Quiz extends Model
{
    protected $fillable = ['title', 'subject', 'description', 'duration_minutes', 'shuffle', 'violation_policy', 'status', 'late_join_minutes'];

    protected $casts = [
        'shuffle' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'results_published_at' => 'datetime',
    ];

    public function resultsPublished(): bool
    {
        return $this->results_published_at !== null;
    }

    /** When every student's own timer must be over (last possible joiner + full duration + 2 min buffer). */
    public function endsAt(): ?Carbon
    {
        return $this->started_at?->copy()->addMinutes($this->late_join_minutes + $this->duration_minutes + 2);
    }

    public function joinClosesAt(): ?Carbon
    {
        return $this->started_at?->copy()->addMinutes($this->late_join_minutes);
    }

    public function hasEnded(): bool
    {
        if ($this->ended_at) {
            return true;
        }

        $end = $this->endsAt();

        return $end !== null && now()->greaterThanOrEqualTo($end);
    }

    public function isJoinable(): bool
    {
        if ($this->status !== 'published' || $this->hasEnded()) {
            return false;
        }

        $closes = $this->joinClosesAt();

        return $closes === null || now()->lessThan($closes);
    }

    /** draft | lobby | running | ended */
    public function phase(): string
    {
        if ($this->status !== 'published') {
            return 'draft';
        }

        if ($this->hasEnded()) {
            return 'ended';
        }

        return $this->started_at ? 'running' : 'lobby';
    }

    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }


    protected static function booted(): void
    {
        static::creating(function (Quiz $quiz) {
            $quiz->join_code = static::generateJoinCode();
        });
    }

    public static function generateJoinCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no confusing 0/O/1/I
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (static::where('join_code', $code)->exists());

        return $code;
    }
}
