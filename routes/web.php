<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CoordinatorDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MonitorSessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentMentorshipController;
use App\Http\Controllers\SubjectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', function (Request $request) {
    return match ($request->user()->role) {
        'coordenador' => redirect()->route('coordinator.dashboard'),
        'monitor' => redirect()->route('monitor.dashboard'),
        default => redirect()->route('student.dashboard'),
    };
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'can:access-student-area'])
    ->prefix('aluno')
    ->name('student.')
    ->group(function (): void {
        Route::get('/dashboard', [StudentMentorshipController::class, 'index'])
            ->name('dashboard');
        Route::get('/monitorias', [StudentMentorshipController::class, 'index'])
            ->name('mentorships.index');
        Route::post('/monitorias/{mentorshipSession}/inscricoes', [StudentMentorshipController::class, 'store'])
            ->name('mentorships.enroll');
        Route::post('/minhas-monitorias/{enrollment}/avaliacoes', [StudentMentorshipController::class, 'storeFeedback'])
            ->name('enrollments.feedback.store');
        Route::get('/minhas-monitorias', [StudentMentorshipController::class, 'myEnrollments'])
            ->name('enrollments.index');
        Route::delete('/minhas-monitorias/{enrollment}', [StudentMentorshipController::class, 'destroy'])
            ->name('enrollments.destroy');
    });

Route::middleware(['auth', 'can:access-monitor-area'])
    ->prefix('monitor')
    ->name('monitor.')
    ->group(function (): void {
        Route::get('/dashboard', [MonitorSessionController::class, 'index'])
            ->name('dashboard');
        Route::get('/sessoes', [MonitorSessionController::class, 'index'])
            ->name('sessions.index');
        Route::get('/sessoes/criar', [MonitorSessionController::class, 'create'])
            ->name('sessions.create');
        Route::post('/sessoes', [MonitorSessionController::class, 'store'])
            ->name('sessions.store');
        Route::get('/sessoes/{mentorshipSession}/editar', [MonitorSessionController::class, 'edit'])
            ->name('sessions.edit');
        Route::get('/sessoes/{mentorshipSession}', [MonitorSessionController::class, 'show'])
            ->name('sessions.show');
        Route::put('/sessoes/{mentorshipSession}', [MonitorSessionController::class, 'update'])
            ->name('sessions.update');
        Route::delete('/sessoes/{mentorshipSession}', [MonitorSessionController::class, 'destroy'])
            ->name('sessions.destroy');
        Route::put('/sessoes/{mentorshipSession}/inscritos/{enrollment}', [MonitorSessionController::class, 'updateEnrollment'])
            ->name('sessions.enrollments.update');
        Route::put('/sessoes/{mentorshipSession}/presencas', [MonitorSessionController::class, 'storeAttendance'])
            ->name('sessions.attendance.store');
        Route::put('/sessoes/{mentorshipSession}/encerrar', [MonitorSessionController::class, 'closeSession'])
            ->name('sessions.close');
    });

Route::middleware(['auth', 'can:view-general-reports'])
    ->prefix('coordenador')
    ->name('coordinator.')
    ->group(function (): void {
        Route::get('/', [CoordinatorDashboardController::class, 'index'])
            ->name('dashboard');
    });

Route::middleware(['auth', 'can:manage-subjects'])
    ->prefix('coordenador/disciplinas')
    ->name('coordinator.subjects.')
    ->group(function (): void {
        Route::get('/', [SubjectController::class, 'index'])->name('index');
        Route::get('/criar', [SubjectController::class, 'create'])->name('create');
        Route::post('/', [SubjectController::class, 'store'])->name('store');
        Route::get('/{subject}/editar', [SubjectController::class, 'edit'])->name('edit');
        Route::put('/{subject}', [SubjectController::class, 'update'])->name('update');
        Route::delete('/{subject}', [SubjectController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'can:manage-announcements'])
    ->prefix('coordenador/avisos')
    ->name('coordinator.announcements.')
    ->group(function (): void {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');
        Route::get('/criar', [AnnouncementController::class, 'create'])->name('create');
        Route::post('/', [AnnouncementController::class, 'store'])->name('store');
        Route::get('/{announcement}/editar', [AnnouncementController::class, 'edit'])->name('edit');
        Route::put('/{announcement}', [AnnouncementController::class, 'update'])->name('update');
        Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->name('destroy');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
