<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_authentication_links_on_the_homepage(): void
    {
        $this->withoutVite();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Entrar')
            ->assertSee('Criar Conta')
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_authenticated_user_sees_dashboard_and_logout_links(): void
    {
        $this->withoutVite();
        $student = User::factory()->create(['role' => 'aluno']);

        $this->actingAs($student)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Painel')
            ->assertSee('Sair')
            ->assertSee(route('dashboard'))
            ->assertSee(route('logout'))
            ->assertDontSee('Criar Conta');
    }

    public function test_homepage_lists_the_six_nearest_open_sessions_with_available_seats(): void
    {
        $this->withoutVite();
        $monitor = User::factory()->create([
            'name' => 'Monitor Exemplo',
            'role' => 'monitor',
        ]);
        $subject = Subject::query()->create([
            'name' => 'Matemática',
            'description' => 'Apoio em matemática.',
        ]);

        $fullSession = $this->makeSession($monitor, $subject, 'Sessão lotada', today()->addDay(), '08:00', 1);
        Enrollment::query()->create([
            'mentorship_session_id' => $fullSession->id,
            'student_id' => User::factory()->create(['role' => 'aluno'])->id,
            'status' => 'confirmada',
            'attended' => false,
        ]);

        $availableSession = $this->makeSession(
            $monitor,
            $subject,
            'Reforço disponível',
            today()->addDay(),
            '09:00',
            3,
        );
        foreach (['pendente', 'confirmada'] as $status) {
            Enrollment::query()->create([
                'mentorship_session_id' => $availableSession->id,
                'student_id' => User::factory()->create(['role' => 'aluno'])->id,
                'status' => $status,
                'attended' => false,
            ]);
        }

        $this->makeSession($monitor, $subject, 'Sessão encerrada', today()->addDay(), '10:00', 5, 'encerrada');
        $this->makeSession($monitor, $subject, 'Sessão cancelada', today()->addDay(), '11:00', 5, 'cancelada');
        $this->makeSession($monitor, $subject, 'Sessão passada', today()->subDay(), '12:00', 5);

        for ($day = 2; $day <= 7; $day++) {
            $this->makeSession(
                $monitor,
                $subject,
                "Sessão futura {$day}",
                today()->addDays($day),
                '14:00',
                4,
            );
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Próximas Monitorias Disponíveis')
            ->assertSeeInOrder([
                'Reforço disponível',
                'Sessão futura 2',
                'Sessão futura 3',
                'Sessão futura 4',
                'Sessão futura 5',
                'Sessão futura 6',
            ])
            ->assertSee('Matemática')
            ->assertSee('Monitor: Monitor Exemplo')
            ->assertSeeText('1 vaga')
            ->assertSee(today()->addDay()->format('d/m/Y'))
            ->assertDontSee('Sessão futura 7')
            ->assertDontSee('Sessão lotada')
            ->assertDontSee('Sessão encerrada')
            ->assertDontSee('Sessão cancelada')
            ->assertDontSee('Sessão passada');
    }

    private function makeSession(
        User $monitor,
        Subject $subject,
        string $title,
        Carbon $date,
        string $startTime,
        int $maxStudents,
        string $status = 'aberta',
    ): MentorshipSession {
        return MentorshipSession::query()->create([
            'monitor_id' => $monitor->id,
            'subject_id' => $subject->id,
            'title' => $title,
            'description' => 'Sessão de apoio escolar.',
            'date' => $date->toDateString(),
            'start_time' => "{$startTime}:00",
            'end_time' => $date->copy()->setTimeFromTimeString($startTime)->addHour()->format('H:i:s'),
            'location' => 'Sala 1',
            'max_students' => $maxStudents,
            'status' => $status,
        ]);
    }
}
