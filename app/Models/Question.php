<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
   protected $fillable = ['type', 'body', 'marks', 'position', 'model_answer', 'keywords', 'explanation'];
protected $casts = ['keywords' => 'array'];

public function quiz() { return $this->belongsTo(Quiz::class); }
public function options() { return $this->hasMany(Option::class)->orderBy('position'); }
}
