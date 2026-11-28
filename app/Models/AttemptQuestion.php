<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttemptQuestion extends Model
{
    protected $fillable = ['question_id', 'position', 'option_order'];
protected $casts = ['option_order' => 'array'];

public function attempt() { return $this->belongsTo(Attempt::class); }
public function question() { return $this->belongsTo(Question::class); }

}
