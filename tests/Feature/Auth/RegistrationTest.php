<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'matricula' => 'ALU-TEST-001',
            'turma' => '1º DS',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('student.dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'matricula' => 'ALU-TEST-001',
            'turma' => '1º DS',
            'role' => 'aluno',
        ]);
    }

    public function test_public_registration_cannot_assign_a_privileged_role(): void
    {
        $this->post('/register', [
            'name' => 'Test Student',
            'matricula' => 'ALU-TEST-002',
            'turma' => '1º DS',
            'email' => 'student@example.com',
            'role' => 'coordenador',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'student@example.com',
            'role' => 'aluno',
        ]);
    }

    public function test_registration_requires_a_class_group(): void
    {
        $this->post('/register', [
            'name' => 'Test Student',
            'matricula' => 'ALU-TEST-003',
            'email' => 'student-without-class@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('turma');
    }
}
