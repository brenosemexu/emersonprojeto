<?php

namespace App\Policies;

use App\Models\MentorshipSession;
use App\Models\User;

class MentorshipSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MentorshipSession $mentorshipSession): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['monitor', 'coordenador'], true);
    }

    public function update(User $user, MentorshipSession $mentorshipSession): bool
    {
        return $this->canManage($user, $mentorshipSession);
    }

    public function delete(User $user, MentorshipSession $mentorshipSession): bool
    {
        return $this->canManage($user, $mentorshipSession);
    }

    public function manageAttendance(User $user, MentorshipSession $mentorshipSession): bool
    {
        return $this->canManage($user, $mentorshipSession);
    }

    private function canManage(User $user, MentorshipSession $mentorshipSession): bool
    {
        return $user->role === 'coordenador'
            || (
                $user->role === 'monitor'
                && (int) $mentorshipSession->monitor_id === (int) $user->getKey()
            );
    }
}
