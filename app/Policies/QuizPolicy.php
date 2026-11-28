<?php

namespace App\Policies;
use App\Models\Quiz;
use App\Models\User;

use Illuminate\Auth\Access\Response;

class QuizPolicy
{
    public function view(User $user, Quiz $quiz): bool
    {
        return (int) $user->id === (int) $quiz->user_id;
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return (int) $user->id === (int) $quiz->user_id;
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return (int) $user->id === (int) $quiz->user_id;
    } 
}
