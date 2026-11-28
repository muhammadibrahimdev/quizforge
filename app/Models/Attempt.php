<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attempt extends Model
{
    protected $fillable = ['student_name', 'roll_no'];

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
