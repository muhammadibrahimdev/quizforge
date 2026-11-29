<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{

    public function attempt()
    {
        return $this->belongsTo(Attempt::class);
    }
    protected $fillable = ['question_id', 'option_id', 'text_answer', 'is_correct', 'marks_awarded', 'grading_status'];
    protected $casts = ['is_correct' => 'boolean'];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
    public function option()
    {
        return $this->belongsTo(Option::class);
    }
}
