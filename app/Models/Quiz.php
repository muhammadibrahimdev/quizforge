<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $fillable = ['title', 'subject', 'description', 'duration_minutes', 'shuffle', 'violation_policy', 'status'];

    protected $casts = ['shuffle' => 'boolean', 'started_at' => 'datetime'];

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
