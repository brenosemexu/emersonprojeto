<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class FeedbackPolicy
{
    public function create(User $user, Enrollment $enrollment): bool
    {
        return $user->role === 'aluno'
            && (int) $enrollment->student_id === (int) $user->getKey()
            && $enrollment->status === 'concluida'
            && $enrollment->attended;
    }
}
