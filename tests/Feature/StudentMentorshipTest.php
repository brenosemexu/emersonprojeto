<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentMentorshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_enroll_once_and_duplicate_enrollment_is_rejected(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession();

        $this->actingAs($student)
            ->post(route('student.mentorships.enroll', $session))
            ->assertRedirect(route('student.enrollments.index'));

        $this->from(route('student.mentorships.index'))
            ->post(route('student.mentorships.enroll', $session))
            ->assertSessionHasErrors('session');

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
        ]);
    }

    public function test_enrollment_is_rejected_when_all_seats_are_occupied(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $otherStudent = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession(['max_students' => 1]);

        Enrollment::query()->create([
            'student_id' => $otherStudent->id,
            'mentorship_session_id' => $session->id,
            'status' => 'confirmada',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->from(route('student.mentorships.index'))
            ->post(route('student.mentorships.enroll', $session))
            ->assertSessionHasErrors('session');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_enrollment_is_rejected_when_it_overlaps_a_confirmed_session(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $date = today()->addDay()->toDateString();
        $confirmedSession = $this->makeSession([
            'date' => $date,
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
        ]);
        $targetSession = $this->makeSession([
            'date' => $date,
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $confirmedSession->id,
            'status' => 'confirmada',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->from(route('student.mentorships.index'))
            ->post(route('student.mentorships.enroll', $targetSession))
            ->assertSessionHasErrors('session');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_enrollment_is_rejected_when_it_overlaps_a_pending_session(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $date = today()->addDay()->toDateString();
        $pendingSession = $this->makeSession([
            'date' => $date,
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
        ]);
        $targetSession = $this->makeSession([
            'date' => $date,
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $pendingSession->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->from(route('student.mentorships.index'))
            ->post(route('student.mentorships.enroll', $targetSession))
            ->assertSessionHasErrors('session');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_student_can_cancel_their_pending_enrollment(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession();
        $enrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->delete(route('student.enrollments.destroy', $enrollment))
            ->assertRedirect(route('student.enrollments.index'));

        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);
    }

    public function test_student_cannot_cancel_another_students_enrollment(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $otherStudent = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession();
        $enrollment = Enrollment::query()->create([
            'student_id' => $otherStudent->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->delete(route('student.enrollments.destroy', $enrollment))
            ->assertForbidden();

        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }

    public function test_catalog_filters_by_subject_date_and_shift_and_shows_remaining_seats(): void
    {
        $this->withoutVite();
        $student = User::factory()->create(['role' => 'aluno']);
        $date = today()->addDay()->toDateString();
        $morningSession = $this->makeSession([
            'title' => 'Sessão matutina',
            'date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
        $this->makeSession([
            'title' => 'Sessão vespertina',
            'date' => $date,
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
        ]);

        $this->actingAs($student)
            ->get(route('student.mentorships.index', [
                'subject_id' => $morningSession->subject_id,
                'date' => $date,
                'shift' => 'manha',
            ]))
            ->assertOk()
            ->assertSee('Sessão matutina')
            ->assertSee('5 vagas')
            ->assertDontSee('Sessão vespertina');
    }

    public function test_my_enrollments_shows_status_and_feedback_form_only_for_completed_attendance(): void
    {
        $this->withoutVite();
        $student = User::factory()->create(['role' => 'aluno']);
        $attendedSession = $this->makeSession(['status' => 'encerrada']);
        $missedSession = $this->makeSession(['status' => 'encerrada']);
        $pendingSession = $this->makeSession();

        $attended = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $attendedSession->id,
            'status' => 'concluida',
            'attended' => true,
        ]);
        $missed = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $missedSession->id,
            'status' => 'concluida',
            'attended' => false,
        ]);
        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $pendingSession->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($student)
            ->get(route('student.enrollments.index'))
            ->assertOk()
            ->assertSee('Concluída')
            ->assertSee('Pendente')
            ->assertSee('Avaliar Monitoria')
            ->assertSee(route('student.enrollments.feedback.store', $attended))
            ->assertDontSee(route('student.enrollments.feedback.store', $missed));
    }

    public function test_student_can_rate_a_completed_attended_mentorship(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession(['status' => 'encerrada']);
        $enrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'concluida',
            'attended' => true,
        ]);

        $this->actingAs($student)
            ->post(route('student.enrollments.feedback.store', $enrollment), [
                'rating' => 5,
                'comment' => 'Explicação clara e muito útil.',
            ])
            ->assertRedirect(route('student.enrollments.index'));

        $this->assertDatabaseHas('feedback', [
            'enrollment_id' => $enrollment->id,
            'rating' => 5,
            'comment' => 'Explicação clara e muito útil.',
        ]);
    }

    public function test_feedback_rating_must_be_between_one_and_five(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession(['status' => 'encerrada']);
        $enrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'concluida',
            'attended' => true,
        ]);

        $this->actingAs($student)
            ->post(route('student.enrollments.feedback.store', $enrollment), ['rating' => 6])
            ->assertSessionHasErrors('rating');

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_student_cannot_rate_without_completed_attendance_or_rate_another_students_session(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);
        $otherStudent = User::factory()->create(['role' => 'aluno']);
        $missedSession = $this->makeSession(['status' => 'encerrada']);
        $attendedSession = $this->makeSession(['status' => 'encerrada']);
        $missedEnrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $missedSession->id,
            'status' => 'concluida',
            'attended' => false,
        ]);
        $otherEnrollment = Enrollment::query()->create([
            'student_id' => $otherStudent->id,
            'mentorship_session_id' => $attendedSession->id,
            'status' => 'concluida',
            'attended' => true,
        ]);

        $this->actingAs($student)
            ->post(route('student.enrollments.feedback.store', $missedEnrollment), ['rating' => 4])
            ->assertForbidden();

        $this->post(route('student.enrollments.feedback.store', $otherEnrollment), ['rating' => 4])
            ->assertForbidden();

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_only_students_can_access_the_student_area(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);

        $this->actingAs($monitor)
            ->get(route('student.mentorships.index'))
            ->assertForbidden();
    }

    private function makeSession(array $overrides = []): MentorshipSession
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $subject = Subject::query()->create([
            'name' => 'Programação Web',
            'description' => 'Fundamentos de desenvolvimento web.',
        ]);

        return MentorshipSession::query()->create(array_merge([
            'monitor_id' => $monitor->id,
            'subject_id' => $subject->id,
            'title' => 'Monitoria de teste',
            'description' => 'Sessão para teste de inscrições.',
            'date' => today()->addDay()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'location' => 'Laboratório 1',
            'max_students' => 5,
            'status' => 'aberta',
        ], $overrides));
    }
}
