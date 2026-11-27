<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoordinatorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_dashboard_shows_monthly_sessions_subject_demand_and_attendance_rate(): void
    {
        $this->withoutVite();
        $coordinator = User::factory()->create(['role' => 'coordenador']);
        $monitor = User::factory()->create(['role' => 'monitor']);
        $students = User::factory(4)->create(['role' => 'aluno']);
        $database = $this->subject('Banco de Dados');
        $portuguese = $this->subject('Português');

        $databaseSession = $this->makeSession($monitor, $database, 'SQL para iniciantes', now()->startOfMonth()->toDateString());
        $portugueseSession = $this->makeSession($monitor, $portuguese, 'Interpretação de texto', now()->startOfMonth()->toDateString());
        $this->makeSession($monitor, $database, 'Sessão do mês passado', now()->subMonth()->startOfMonth()->toDateString());

        $this->enroll($students[0], $databaseSession, 'concluida', true);
        $this->enroll($students[1], $databaseSession, 'concluida', false);
        $this->enroll($students[2], $databaseSession, 'pendente', false);
        $this->enroll($students[3], $portugueseSession, 'concluida', true);

        $this->actingAs($coordinator)
            ->get(route('coordinator.dashboard'))
            ->assertOk()
            ->assertSee('Monitorias neste mês')
            ->assertSee('66,7%')
            ->assertSee('Banco de Dados')
            ->assertSee('3 inscrições');
    }

    public function test_only_coordinators_can_view_the_dashboard_and_manage_announcements(): void
    {
        $student = User::factory()->create(['role' => 'aluno']);

        $this->actingAs($student)
            ->get(route('coordinator.dashboard'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('coordinator.announcements.index'))
            ->assertForbidden();
    }

    public function test_homepage_shows_published_announcements_but_not_scheduled_ones(): void
    {
        $this->withoutVite();
        Announcement::query()->create([
            'title' => 'Reunião de monitoria',
            'content' => 'A reunião será na biblioteca.',
            'published_at' => now()->subHour(),
        ]);
        Announcement::query()->create([
            'title' => 'Aviso futuro',
            'content' => 'Este aviso ainda está agendado.',
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Reunião de monitoria')
            ->assertSee('A reunião será na biblioteca.')
            ->assertDontSee('Aviso futuro');
    }

    public function test_coordinator_can_create_an_announcement(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordenador']);

        $this->actingAs($coordinator)
            ->post(route('coordinator.announcements.store'), [
                'title' => 'Calendário de monitorias',
                'content' => 'Confira os novos horários no portal.',
                'published_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('coordinator.announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'title' => 'Calendário de monitorias',
            'content' => 'Confira os novos horários no portal.',
        ]);
    }

    public function test_coordinator_can_update_and_delete_an_announcement(): void
    {
        $coordinator = User::factory()->create(['role' => 'coordenador']);
        $announcement = Announcement::query()->create([
            'title' => 'Aviso inicial',
            'content' => 'Conteúdo inicial.',
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($coordinator)
            ->put(route('coordinator.announcements.update', $announcement), [
                'title' => 'Aviso atualizado',
                'content' => 'Conteúdo atualizado.',
                'published_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('coordinator.announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Aviso atualizado',
            'content' => 'Conteúdo atualizado.',
        ]);

        $this->delete(route('coordinator.announcements.destroy', $announcement))
            ->assertRedirect(route('coordinator.announcements.index'));

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_coordinator_can_render_announcement_management_pages(): void
    {
        $this->withoutVite();
        $coordinator = User::factory()->create(['role' => 'coordenador']);
        $announcement = Announcement::query()->create([
            'title' => 'Aviso para edição',
            'content' => 'Conteúdo do aviso.',
            'published_at' => now(),
        ]);

        $this->actingAs($coordinator)
            ->get(route('coordinator.announcements.index'))
            ->assertOk()
            ->assertSee('Mural de avisos');

        $this->get(route('coordinator.announcements.create'))
            ->assertOk()
            ->assertSee('Criar aviso');

        $this->get(route('coordinator.announcements.edit', $announcement))
            ->assertOk()
            ->assertSee('Editar aviso');
    }

    private function subject(string $name): Subject
    {
        return Subject::query()->create([
            'name' => $name,
            'description' => 'Disciplina técnica da escola.',
        ]);
    }

    private function makeSession(User $monitor, Subject $subject, string $title, string $date): MentorshipSession
    {
        return MentorshipSession::query()->create([
            'monitor_id' => $monitor->id,
            'subject_id' => $subject->id,
            'title' => $title,
            'description' => 'Sessão de apoio escolar.',
            'date' => $date,
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'location' => 'Sala 1',
            'max_students' => 10,
            'status' => 'encerrada',
        ]);
    }

    private function enroll(User $student, MentorshipSession $session, string $status, bool $attended): void
    {
        Enrollment::query()->create([
            'student_id' => $student->id,
            'mentorship_session_id' => $session->id,
            'status' => $status,
            'attended' => $attended,
        ]);
    }
}
