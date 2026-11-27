<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $fillable = ['title', 'subject', 'description', 'duration_minutes', 'shuffle', 'violation_policy', 'status'];

public function user() { return $this->belongsTo(User::class); }
public function questions() { return $this->hasMany(Question::class)->orderBy('position'); }
}
