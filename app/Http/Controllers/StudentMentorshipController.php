<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\MentorshipSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentMentorshipController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'date' => ['nullable', 'date', 'after_or_equal:today'],
            'shift' => ['nullable', Rule::in(['manha', 'tarde', 'noite'])],
        ]);

        $sessions = MentorshipSession::query()
            ->with(['subject', 'monitor'])
            ->withCount([
                'enrollments as active_enrollments_count' => fn (Builder $query) => $query
                    ->whereIn('status', ['pendente', 'confirmada']),
            ])
            ->where('status', 'aberta')
            ->where(function (Builder $query): void {
                $query->whereDate('date', '>', today()->toDateString())
                    ->orWhere(function (Builder $query): void {
                        $query->whereDate('date', today()->toDateString())
                            ->where('start_time', '>', now()->format('H:i:s'));
                    });
            })
            ->when(
                $filters['subject_id'] ?? null,
                fn (Builder $query, int $subjectId) => $query->where('subject_id', $subjectId),
            )
            ->when(
                $filters['date'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('date', $date),
            )
            ->when($filters['shift'] ?? null, function (Builder $query, string $shift): void {
                match ($shift) {
                    'manha' => $query->where('start_time', '<', '12:00:00'),
                    'tarde' => $query->where('start_time', '>=', '12:00:00')
                        ->where('start_time', '<', '18:00:00'),
                    'noite' => $query->where('start_time', '>=', '18:00:00'),
                };
            })
            ->orderBy('date')
            ->orderBy('start_time')
            ->paginate(9)
            ->withQueryString();

        $subjects = Subject::query()->orderBy('name')->get();
        $enrolledSessionIds = Enrollment::query()
            ->where('student_id', $request->user()->getKey())
            ->pluck('mentorship_session_id')
            ->all();

        return view('student.mentorships.index', [
            'sessions' => $sessions,
            'subjects' => $subjects,
            'filters' => $filters,
            'enrolledSessionIds' => $enrolledSessionIds,
        ]);
    }

    public function store(Request $request, MentorshipSession $mentorshipSession): RedirectResponse
    {
        $studentId = $request->user()->getKey();
        $sessionId = $mentorshipSession->getKey();

        DB::transaction(function () use ($studentId, $sessionId): void {
            $student = User::query()->lockForUpdate()->findOrFail($studentId);
            $session = MentorshipSession::query()->lockForUpdate()->findOrFail($sessionId);

            Gate::forUser($student)->authorize('create', [Enrollment::class, $session]);

            $alreadyEnrolled = Enrollment::query()
                ->where('student_id', $student->getKey())
                ->where('mentorship_session_id', $session->getKey())
                ->exists();

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages([
                    'session' => 'Você já possui uma inscrição nesta monitoria.',
                ]);
            }

            $occupiedSeats = $session->enrollments()
                ->whereIn('status', ['pendente', 'confirmada'])
                ->count();

            if ($occupiedSeats >= $session->max_students) {
                throw ValidationException::withMessages([
                    'session' => 'Não há vagas disponíveis nesta monitoria.',
                ]);
            }

            $hasActiveConflict = Enrollment::query()
                ->where('student_id', $student->getKey())
                ->whereIn('status', ['pendente', 'confirmada'])
                ->where('mentorship_session_id', '!=', $session->getKey())
                ->whereHas('mentorshipSession', function (Builder $query) use ($session): void {
                    $query->where('status', 'aberta')
                        ->whereDate('date', $session->date)
                        ->where('start_time', '<', $session->end_time)
                        ->where('end_time', '>', $session->start_time);
                })
                ->exists();

            if ($hasActiveConflict) {
                throw ValidationException::withMessages([
                    'session' => 'Esta monitoria conflita com outra inscrição ativa no mesmo horário.',
                ]);
            }

            Enrollment::query()->create([
                'mentorship_session_id' => $session->getKey(),
                'student_id' => $student->getKey(),
                'status' => 'pendente',
                'attended' => false,
            ]);
        });

        return redirect()
            ->route('student.enrollments.index')
            ->with('status', 'Inscrição enviada. Ela ficará pendente até a confirmação do monitor.');
    }

    public function myEnrollments(Request $request): View
    {
        $enrollments = Enrollment::query()
            ->with(['mentorshipSession.subject', 'mentorshipSession.monitor', 'feedbacks'])
            ->where('student_id', $request->user()->getKey())
            ->latest()
            ->paginate(10);

        return view('student.enrollments.index', ['enrollments' => $enrollments]);
    }

    public function storeFeedback(Request $request, Enrollment $enrollment): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('create', [Feedback::class, $enrollment]);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        Feedback::query()->updateOrCreate(
            ['enrollment_id' => $enrollment->getKey()],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ],
        );

        return redirect()
            ->route('student.enrollments.index')
            ->with('status', 'Avaliação enviada. Obrigado pelo retorno!');
    }

    public function destroy(Request $request, Enrollment $enrollment): RedirectResponse
    {
        DB::transaction(function () use ($request, $enrollment): void {
            $lockedEnrollment = Enrollment::query()
                ->lockForUpdate()
                ->findOrFail($enrollment->getKey());

            Gate::forUser($request->user())->authorize('cancel', $lockedEnrollment);

            $lockedEnrollment->delete();
        });

        return redirect()
            ->route('student.enrollments.index')
            ->with('status', 'Sua inscrição foi cancelada.');
    }
}
