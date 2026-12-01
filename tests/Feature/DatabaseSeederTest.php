<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Announcement;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_school_sample_data_idempotently(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::query()->where('role', 'coordenador')->count());
        $this->assertSame(3, User::query()->where('role', 'monitor')->count());
        $this->assertSame(5, User::query()->where('role', 'aluno')->count());
        $this->assertSame(6, Subject::query()->count());
        $this->assertSame(8, MentorshipSession::query()->count());
        $this->assertSame(22, Enrollment::query()->count());
        $this->assertSame(3, Announcement::query()->count());
        $this->assertSame(4, Feedback::query()->count());
        $this->assertSame(
            4,
            Enrollment::query()->where('status', 'concluida')->where('attended', true)->count(),
        );
        $this->assertSame(
            2,
            Enrollment::query()->where('status', 'concluida')->where('attended', false)->count(),
        );
    }
}
