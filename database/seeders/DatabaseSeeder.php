<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Announcement;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'coordenador@escola.com'],
            [
                'name' => 'Mariana Costa',
                'matricula' => 'COORD-2026-001',
                'turma' => null,
                'role' => 'coordenador',
                'password' => 'password',
            ],
        );

        $monitors = collect([
            [
                'name' => 'Lucas Almeida',
                'email' => 'monitor1@escola.com',
                'matricula' => 'MON-2026-001',
                'turma' => '3º DS',
            ],
            [
                'name' => 'Beatriz Santos',
                'email' => 'monitor2@escola.com',
                'matricula' => 'MON-2026-002',
                'turma' => '3º DS',
            ],
            [
                'name' => 'Rafael Oliveira',
                'email' => 'monitor3@escola.com',
                'matricula' => 'MON-2026-003',
                'turma' => '2º DS',
            ],
        ])->map(fn (array $monitor) => User::updateOrCreate(
            ['email' => $monitor['email']],
            [
                ...$monitor,
                'role' => 'monitor',
                'password' => 'password',
            ],
        ))->values();

        $students = collect([
            ['name' => 'Ana Clara Souza', 'turma' => '1º DS'],
            ['name' => 'Pedro Henrique Lima', 'turma' => '1º DS'],
            ['name' => 'Camila Rodrigues', 'turma' => '2º DS'],
            ['name' => 'João Miguel Ferreira', 'turma' => '2º ADM'],
            ['name' => 'Isabela Martins', 'turma' => '1º ADM'],
        ])->map(fn (array $student, int $index) => User::updateOrCreate(
            ['email' => sprintf('aluno%d@escola.com', $index + 1)],
            [
                ...$student,
                'matricula' => sprintf('ALU-2026-%03d', $index + 1),
                'role' => 'aluno',
                'password' => 'password',
            ],
        ))->values();

        $subjects = collect([
            ['name' => 'Matemática', 'description' => 'Álgebra, funções, geometria e preparação para avaliações.'],
            ['name' => 'Programação Web', 'description' => 'HTML, CSS, JavaScript e fundamentos de aplicações web.'],
            ['name' => 'Banco de Dados', 'description' => 'Modelagem relacional, SQL e normalização de dados.'],
            ['name' => 'Física', 'description' => 'Mecânica, energia, eletricidade e resolução de exercícios.'],
            ['name' => 'Português', 'description' => 'Interpretação de texto, gramática e produção textual.'],
            ['name' => 'Química', 'description' => 'Estrutura da matéria, reações e cálculos químicos.'],
        ])->mapWithKeys(fn (array $subject) => [
            $subject['name'] => Subject::updateOrCreate(
                ['name' => $subject['name']],
                ['description' => $subject['description']],
            ),
        ]);

        foreach ([
            [
                'title' => 'Inscrições para as monitorias abertas',
                'content' => 'Confira as próximas sessões disponíveis e faça sua inscrição pelo portal.',
            ],
            [
                'title' => 'Calendário de avaliações',
                'content' => 'As avaliações do ensino médio e dos cursos técnicos estão disponíveis no calendário escolar.',
            ],
            [
                'title' => 'Uso dos laboratórios',
                'content' => 'Lembre-se de respeitar os horários e as orientações de uso dos laboratórios de informática e ciências.',
            ],
        ] as $announcement) {
            Announcement::updateOrCreate(
                ['title' => $announcement['title']],
                [...$announcement, 'published_at' => now()],
            );
        }

        $sessionData = [
            [
                'title' => 'Revisão de funções e equações',
                'description' => 'Resolução orientada de exercícios de funções do primeiro e segundo grau.',
                'date' => today()->addDays(2)->toDateString(),
                'start_time' => '14:00:00',
                'end_time' => '15:30:00',
                'location' => 'Sala de estudos 1',
                'max_students' => 8,
                'status' => 'aberta',
                'monitor_id' => $monitors[0]->id,
                'subject_id' => $subjects['Matemática']->id,
                'enrollments' => [[0, 'confirmada'], [1, 'confirmada'], [2, 'pendente']],
            ],
            [
                'title' => 'HTML e CSS na prática',
                'description' => 'Construção de uma página responsiva usando estrutura semântica e estilos.',
                'date' => today()->addDays(3)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'location' => 'Laboratório de Informática 2',
                'max_students' => 12,
                'status' => 'aberta',
                'monitor_id' => $monitors[1]->id,
                'subject_id' => $subjects['Programação Web']->id,
                'enrollments' => [[1, 'confirmada'], [2, 'confirmada'], [3, 'pendente']],
            ],
            [
                'title' => 'SQL e modelagem relacional',
                'description' => 'Consultas básicas, relacionamentos e boas práticas de modelagem.',
                'date' => today()->addDays(4)->toDateString(),
                'start_time' => '13:30:00',
                'end_time' => '15:00:00',
                'location' => 'Laboratório de Informática 1',
                'max_students' => 10,
                'status' => 'aberta',
                'monitor_id' => $monitors[2]->id,
                'subject_id' => $subjects['Banco de Dados']->id,
                'enrollments' => [[0, 'confirmada'], [3, 'confirmada'], [4, 'pendente']],
            ],
            [
                'title' => 'Cinemática e movimento',
                'description' => 'Revisão de velocidade média, aceleração e gráficos do movimento.',
                'date' => today()->addDays(6)->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '10:30:00',
                'location' => 'Sala de Física',
                'max_students' => 8,
                'status' => 'aberta',
                'monitor_id' => $monitors[0]->id,
                'subject_id' => $subjects['Física']->id,
                'enrollments' => [[2, 'confirmada'], [4, 'recusada']],
            ],
            [
                'title' => 'Interpretação e redação técnica',
                'description' => 'Estratégias de leitura e organização de um texto claro e objetivo.',
                'date' => today()->addDays(8)->toDateString(),
                'start_time' => '15:00:00',
                'end_time' => '16:30:00',
                'location' => 'Biblioteca',
                'max_students' => 10,
                'status' => 'aberta',
                'monitor_id' => $monitors[1]->id,
                'subject_id' => $subjects['Português']->id,
                'enrollments' => [[0, 'confirmada'], [1, 'pendente']],
            ],
            [
                'title' => 'Reações químicas e balanceamento',
                'description' => 'Prática de identificação e balanceamento de equações químicas.',
                'date' => today()->subDays(3)->toDateString(),
                'start_time' => '14:00:00',
                'end_time' => '15:30:00',
                'location' => 'Laboratório de Química',
                'max_students' => 8,
                'status' => 'encerrada',
                'monitor_id' => $monitors[2]->id,
                'subject_id' => $subjects['Química']->id,
                'enrollments' => [[1, 'concluida'], [2, 'concluida', false], [3, 'concluida']],
            ],
            [
                'title' => 'Consultas SQL e normalização',
                'description' => 'Exercícios de consultas e revisão das formas normais.',
                'date' => today()->subDays(7)->toDateString(),
                'start_time' => '13:30:00',
                'end_time' => '15:00:00',
                'location' => 'Laboratório de Informática 1',
                'max_students' => 10,
                'status' => 'encerrada',
                'monitor_id' => $monitors[0]->id,
                'subject_id' => $subjects['Banco de Dados']->id,
                'enrollments' => [[0, 'concluida'], [4, 'concluida', false], [2, 'concluida']],
            ],
            [
                'title' => 'Geometria e resolução de problemas',
                'description' => 'Revisão de áreas, perímetros e estratégias para problemas geométricos.',
                'date' => today()->addDays(10)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '11:30:00',
                'location' => 'Sala de estudos 2',
                'max_students' => 8,
                'status' => 'aberta',
                'monitor_id' => $monitors[1]->id,
                'subject_id' => $subjects['Matemática']->id,
                'enrollments' => [[0, 'confirmada'], [2, 'pendente'], [4, 'confirmada']],
            ],
        ];

        foreach ($sessionData as $data) {
            $enrollmentData = $data['enrollments'];
            unset($data['enrollments']);

            $session = MentorshipSession::updateOrCreate(
                ['title' => $data['title']],
                $data,
            );

            foreach ($enrollmentData as $enrollment) {
                [$studentIndex, $status] = $enrollment;

                $enrollmentRecord = Enrollment::updateOrCreate(
                    [
                        'mentorship_session_id' => $session->id,
                        'student_id' => $students[$studentIndex]->id,
                    ],
                    [
                        'status' => $status,
                        'attended' => $enrollment[2] ?? ($status === 'concluida'),
                    ],
                );

                if ($status === 'concluida' && ($enrollment[2] ?? true)) {
                    Feedback::updateOrCreate(
                        ['enrollment_id' => $enrollmentRecord->id],
                        [
                            'rating' => $studentIndex % 2 === 0 ? 5 : 4,
                            'comment' => 'A monitoria ajudou a esclarecer o conteúdo.',
                        ],
                    );
                }
            }
        }
    }
}
