<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_can_create_a_session_assigned_to_themselves(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $subject = $this->subject();

        $this->actingAs($monitor)
            ->post(route('monitor.sessions.store'), [
                'subject_id' => $subject->id,
                'title' => 'HTML e CSS para iniciantes',
                'description' => 'Construção de uma página simples.',
                'date' => today()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '10:30',
                'location' => 'Laboratório de Informática 2',
                'max_students' => 12,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('mentorship_sessions', [
            'monitor_id' => $monitor->id,
            'subject_id' => $subject->id,
            'title' => 'HTML e CSS para iniciantes',
            'status' => 'aberta',
        ]);
    }

    public function test_monitor_cannot_edit_another_monitors_session(): void
    {
        $owner = User::factory()->create(['role' => 'monitor']);
        $otherMonitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($owner);

        $this->actingAs($otherMonitor)
            ->get(route('monitor.sessions.edit', $session))
            ->assertForbidden();
    }

    public function test_monitor_can_edit_their_own_session_without_changing_its_owner(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($monitor);

        $this->actingAs($monitor)
            ->put(route('monitor.sessions.update', $session), [
                'subject_id' => $session->subject_id,
                'title' => 'Título atualizado',
                'description' => 'Descrição atualizada.',
                'date' => today()->addDays(2)->toDateString(),
                'start_time' => '16:00',
                'end_time' => '17:00',
                'location' => 'Laboratório 3',
                'max_students' => 10,
            ])
            ->assertRedirect(route('monitor.sessions.show', $session));

        $this->assertDatabaseHas('mentorship_sessions', [
            'id' => $session->id,
            'monitor_id' => $monitor->id,
            'title' => 'Título atualizado',
            'max_students' => 10,
        ]);
    }

    public function test_monitor_cannot_reduce_capacity_below_active_enrollments(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($monitor);
        $student = User::factory()->create(['role' => 'aluno']);
        $anotherStudent = User::factory()->create(['role' => 'aluno']);
        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'confirmada',
            'attended' => false,
        ]);
        Enrollment::query()->create([
            'student_id' => $anotherStudent->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($monitor)
            ->from(route('monitor.sessions.edit', $session))
            ->put(route('monitor.sessions.update', $session), [
                'subject_id' => $session->subject_id,
                'title' => $session->title,
                'description' => $session->description,
                'date' => today()->addDay()->toDateString(),
                'start_time' => '14:00',
                'end_time' => '15:30',
                'location' => $session->location,
                'max_students' => 1,
            ])
            ->assertSessionHasErrors('max_students');
    }

    public function test_monitor_can_delete_an_unregistered_session(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($monitor);

        $this->actingAs($monitor)
            ->delete(route('monitor.sessions.destroy', $session))
            ->assertRedirect(route('monitor.sessions.index'));

        $this->assertDatabaseMissing('mentorship_sessions', ['id' => $session->id]);
    }

    public function test_monitor_can_view_their_session_and_pending_enrollment_controls(): void
    {
        $this->withoutVite();
        $monitor = User::factory()->create(['role' => 'monitor']);
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession($monitor);
        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($monitor)
            ->get(route('monitor.sessions.show', $session))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('Confirmar')
            ->assertSee('Recusar');
    }

    public function test_monitor_can_see_separate_attendance_and_close_controls_after_session_starts(): void
    {
        $this->withoutVite();
        $monitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($monitor, [
            'date' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($monitor)
            ->get(route('monitor.sessions.show', $session))
            ->assertOk()
            ->assertSee('Marcar presença')
            ->assertSee('Salvar presença')
            ->assertSee('Encerrar Monitoria')
            ->assertSee(route('monitor.sessions.close', $session));
    }

    public function test_monitor_can_render_session_list_create_and_edit_pages(): void
    {
        $this->withoutVite();
        $monitor = User::factory()->create(['role' => 'monitor']);
        $session = $this->makeSession($monitor);

        $this->actingAs($monitor)
            ->get(route('monitor.sessions.index'))
            ->assertOk()
            ->assertSee('Sessões de monitoria');

        $this->get(route('monitor.sessions.create'))
            ->assertOk()
            ->assertSee('Cadastrar sessão');

        $this->get(route('monitor.sessions.edit', $session))
            ->assertOk()
            ->assertSee('Editar sessão');
    }

    public function test_monitor_can_approve_a_pending_enrollment(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $student = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession($monitor);
        $enrollment = Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($monitor)
            ->put(route('monitor.sessions.enrollments.update', [$session, $enrollment]), [
                'status' => 'confirmada',
            ])
            ->assertRedirect(route('monitor.sessions.show', $session));

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'status' => 'confirmada',
        ]);
    }

    public function test_monitor_can_record_attendance_then_close_the_session(): void
    {
        $monitor = User::factory()->create(['role' => 'monitor']);
        $attendingStudent = User::factory()->create(['role' => 'aluno']);
        $pendingStudent = User::factory()->create(['role' => 'aluno']);
        $session = $this->makeSession($monitor, [
            'date' => today()->subDay()->toDateString(),
        ]);
        $confirmedEnrollment = Enrollment::query()->create([
            'student_id' => $attendingStudent->id,
            'mentorship_session_id' => $session->id,
            'status' => 'confirmada',
            'attended' => false,
        ]);
        $pendingEnrollment = Enrollment::query()->create([
            'student_id' => $pendingStudent->id,
            'mentorship_session_id' => $session->id,
            'status' => 'pendente',
            'attended' => false,
        ]);

        $this->actingAs($monitor)
            ->put(route('monitor.sessions.attendance.store', $session), [
                'attended_ids' => [$confirmedEnrollment->id],
            ])
            ->assertRedirect(route('monitor.sessions.show', $session));

        $this->assertDatabaseHas('mentorship_sessions', [
            'id' => $session->id,
            'status' => 'aberta',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'id' => $confirmedEnrollment->id,
            'status' => 'confirmada',
            'attended' => true,
        ]);

        $this->put(route('monitor.sessions.close', $session))
            ->assertRedirect(route('monitor.sessions.show', $session));

        $this->assertDatabaseHas('mentorship_sessions', [
            'id' => $session->id,
            'status' => 'encerrada',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'id' => $confirmedEnrollment->id,
            'status' => 'concluida',
            'attended' => true,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'id' => $pendingEnrollment->id,
            'status' => 'recusada',
        ]);
    }

    private function makeSession(User $monitor, array $overrides = []): MentorshipSession
    {
        return MentorshipSession::query()->create(array_merge([
            'monitor_id' => $monitor->id,
            'subject_id' => $this->subject()->id,
            'title' => 'Sessão de monitoria',
            'description' => 'Revisão e resolução de exercícios.',
            'date' => today()->addDay()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'location' => 'Sala 1',
            'max_students' => 8,
            'status' => 'aberta',
        ], $overrides));
    }

    private function subject(): Subject
    {
        return Subject::query()->create([
            'name' => 'Programação Web',
            'description' => 'Desenvolvimento de aplicações web.',
        ]);
    }
}
