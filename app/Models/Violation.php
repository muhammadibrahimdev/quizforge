<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{
    protected $guarded = [];
    protected $casts = ['occurred_at' => 'datetime'];

    public function attempt()
    {
        return $this->belongsTo(Attempt::class);
    }
}
