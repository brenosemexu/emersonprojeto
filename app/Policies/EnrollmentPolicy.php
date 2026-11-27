<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\MentorshipSession;
use App\Models\User;
use Illuminate\Support\Carbon;

class EnrollmentPolicy
{
    public function create(User $user, MentorshipSession $mentorshipSession): bool
    {
        return $user->role === 'aluno'
            && $mentorshipSession->status === 'aberta'
            && Carbon::parse($mentorshipSession->date.' '.$mentorshipSession->start_time)->isFuture();
    }

    public function cancel(User $user, Enrollment $enrollment): bool
    {
        return $user->role === 'aluno'
            && (int) $enrollment->student_id === (int) $user->getKey()
            && in_array($enrollment->status, ['pendente', 'confirmada'], true);
    }
}
