<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_only_coordinators_can_create_and_edit_subjects_or_view_general_reports(): void
    {
        $coordinator = $this->user('coordenador');
        $monitor = $this->user('monitor');

        $this->assertTrue(Gate::forUser($coordinator)->allows('create', Subject::class));
        $this->assertTrue(Gate::forUser($coordinator)->allows('update', new Subject));
        $this->assertTrue(Gate::forUser($coordinator)->allows('view-general-reports'));

        $this->assertFalse(Gate::forUser($monitor)->allows('create', Subject::class));
        $this->assertFalse(Gate::forUser($monitor)->allows('update', new Subject));
        $this->assertFalse(Gate::forUser($monitor)->allows('view-general-reports'));
    }

    public function test_monitors_can_manage_only_their_own_sessions_and_coordinators_can_manage_any_session(): void
    {
        $monitor = $this->user('monitor', 10);
        $otherMonitor = $this->user('monitor', 11);
        $coordinator = $this->user('coordenador', 12);
        $session = (new MentorshipSession)->forceFill(['monitor_id' => 10]);

        $this->assertTrue(Gate::forUser($monitor)->allows('create', MentorshipSession::class));
        $this->assertTrue(Gate::forUser($monitor)->allows('update', $session));
        $this->assertTrue(Gate::forUser($monitor)->allows('manageAttendance', $session));
        $this->assertFalse(Gate::forUser($otherMonitor)->allows('update', $session));
        $this->assertFalse(Gate::forUser($otherMonitor)->allows('manageAttendance', $session));
        $this->assertTrue(Gate::forUser($coordinator)->allows('update', $session));
        $this->assertTrue(Gate::forUser($coordinator)->allows('manageAttendance', $session));
    }

    public function test_only_students_can_enroll_in_open_sessions(): void
    {
        $student = $this->user('aluno');
        $monitor = $this->user('monitor');
        $sessionAttributes = [
            'date' => today()->addDay()->toDateString(),
            'start_time' => '14:00:00',
        ];
        $openSession = (new MentorshipSession)->forceFill($sessionAttributes + ['status' => 'aberta']);
        $closedSession = (new MentorshipSession)->forceFill($sessionAttributes + ['status' => 'encerrada']);

        $this->assertTrue(Gate::forUser($student)->allows(
            'create',
            [Enrollment::class, $openSession],
        ));
        $this->assertFalse(Gate::forUser($student)->allows(
            'create',
            [Enrollment::class, $closedSession],
        ));
        $this->assertFalse(Gate::forUser($monitor)->allows(
            'create',
            [Enrollment::class, $openSession],
        ));
    }

    public function test_only_a_student_with_a_completed_enrollment_can_submit_feedback(): void
    {
        $student = $this->user('aluno', 20);
        $otherStudent = $this->user('aluno', 21);
        $completedEnrollment = (new Enrollment)->forceFill([
            'student_id' => 20,
            'status' => 'concluida',
            'attended' => true,
        ]);
        $pendingEnrollment = (new Enrollment)->forceFill([
            'student_id' => 20,
            'status' => 'pendente',
            'attended' => false,
        ]);
        $absentEnrollment = (new Enrollment)->forceFill([
            'student_id' => 20,
            'status' => 'concluida',
            'attended' => false,
        ]);

        $this->assertTrue(Gate::forUser($student)->allows(
            'create',
            [Feedback::class, $completedEnrollment],
        ));
        $this->assertFalse(Gate::forUser($student)->allows(
            'create',
            [Feedback::class, $pendingEnrollment],
        ));
        $this->assertFalse(Gate::forUser($student)->allows(
            'create',
            [Feedback::class, $absentEnrollment],
        ));
        $this->assertFalse(Gate::forUser($otherStudent)->allows(
            'create',
            [Feedback::class, $completedEnrollment],
        ));
    }

    private function user(string $role, int $id = 1): User
    {
        return (new User)->forceFill([
            'id' => $id,
            'role' => $role,
        ]);
    }
}
