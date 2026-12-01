<?php

namespace App\Providers;

use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use App\Policies\EnrollmentPolicy;
use App\Policies\FeedbackPolicy;
use App\Policies\MentorshipSessionPolicy;
use App\Policies\SubjectPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Subject::class, SubjectPolicy::class);
        Gate::policy(MentorshipSession::class, MentorshipSessionPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);

        Gate::define(
            'view-general-reports',
            fn (User $user): bool => $user->role === 'coordenador',
        );

        Gate::define(
            'access-student-area',
            fn (User $user): bool => $user->role === 'aluno',
        );

        Gate::define(
            'access-monitor-area',
            fn (User $user): bool => in_array($user->role, ['monitor', 'coordenador'], true),
        );

        Gate::define(
            'manage-announcements',
            fn (User $user): bool => $user->role === 'coordenador',
        );

        Gate::define(
            'manage-subjects',
            fn (User $user): bool => $user->role === 'coordenador',
        );
    }
}
