<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\MentorshipSession;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonitorSessionController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = MentorshipSession::query()
            ->with(['subject', 'monitor'])
            ->withCount([
                'enrollments as active_enrollments_count' => fn (Builder $query) => $query
                    ->whereIn('status', ['pendente', 'confirmada']),
                'enrollments',
            ])
            ->when(
                $request->user()->role === 'monitor',
                fn (Builder $query) => $query->where('monitor_id', $request->user()->getKey()),
            )
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->paginate(10);

        return view('monitor.sessions.index', ['sessions' => $sessions]);
    }

    public function create(): View
    {
        Gate::authorize('create', MentorshipSession::class);

        return view('monitor.sessions.create', [
            'subjects' => Subject::query()->orderBy('name')->get(),
            'mentorshipSession' => new MentorshipSession,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', MentorshipSession::class);

        $data = $this->validatedSessionData($request, creating: true);
        $data['monitor_id'] = $request->user()->getKey();
        $data['status'] = 'aberta';

        $mentorshipSession = MentorshipSession::query()->create($data);

        return redirect()
            ->route('monitor.sessions.show', $mentorshipSession)
            ->with('status', 'A sessão de monitoria foi criada.');
    }

    public function show(MentorshipSession $mentorshipSession): View
    {
        Gate::authorize('manageAttendance', $mentorshipSession);

        $mentorshipSession->load([
            'subject',
            'monitor',
            'enrollments' => fn (HasMany $query) => $query->with('student')->orderBy('created_at'),
        ]);

        $canTakeAttendance = $mentorshipSession->status === 'aberta'
            && $this->sessionHasStarted($mentorshipSession);

        return view('monitor.sessions.show', [
            'mentorshipSession' => $mentorshipSession,
            'canTakeAttendance' => $canTakeAttendance,
        ]);
    }

    public function edit(MentorshipSession $mentorshipSession): View
    {
        Gate::authorize('update', $mentorshipSession);

        return view('monitor.sessions.edit', [
            'subjects' => Subject::query()->orderBy('name')->get(),
            'mentorshipSession' => $mentorshipSession,
        ]);
    }

    public function update(Request $request, MentorshipSession $mentorshipSession): RedirectResponse
    {
        Gate::authorize('update', $mentorshipSession);

        DB::transaction(function () use ($request, $mentorshipSession): void {
            $session = MentorshipSession::query()
                ->lockForUpdate()
                ->findOrFail($mentorshipSession->getKey());

            Gate::forUser($request->user())->authorize('update', $session);

            $data = $this->validatedSessionData($request, creating: false, session: $session);
            $occupiedSeats = $session->enrollments()
                ->whereIn('status', ['pendente', 'confirmada'])
                ->count();

            if ($data['max_students'] < $occupiedSeats) {
                throw ValidationException::withMessages([
                    'max_students' => 'O limite não pode ser menor que o número de inscrições pendentes ou confirmadas.',
                ]);
            }

            $session->update($data);
        });

        return redirect()
            ->route('monitor.sessions.show', $mentorshipSession)
            ->with('status', 'A sessão de monitoria foi atualizada.');
    }

    public function destroy(MentorshipSession $mentorshipSession): RedirectResponse
    {
        DB::transaction(function () use ($mentorshipSession): void {
            $session = MentorshipSession::query()
                ->lockForUpdate()
                ->findOrFail($mentorshipSession->getKey());

            Gate::authorize('delete', $session);

            if ($session->enrollments()->exists()) {
                throw ValidationException::withMessages([
                    'session' => 'Não é possível excluir uma sessão com inscrições. Cancele ou gerencie as inscrições primeiro.',
                ]);
            }

            $session->delete();
        });

        return redirect()
            ->route('monitor.sessions.index')
            ->with('status', 'A sessão de monitoria foi excluída.');
    }

    public function updateEnrollment(
        Request $request,
        MentorshipSession $mentorshipSession,
        Enrollment $enrollment,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmada', 'recusada'])],
        ]);

        DB::transaction(function () use ($request, $mentorshipSession, $enrollment, $validated): void {
            $session = MentorshipSession::query()
                ->lockForUpdate()
                ->findOrFail($mentorshipSession->getKey());

            Gate::forUser($request->user())->authorize('manageAttendance', $session);
            $this->ensureSessionAcceptsEnrollmentDecisions($session);

            $lockedEnrollment = $session->enrollments()
                ->lockForUpdate()
                ->findOrFail($enrollment->getKey());

            if ($lockedEnrollment->status !== 'pendente') {
                throw ValidationException::withMessages([
                    'enrollment' => 'Somente inscrições pendentes podem ser aprovadas ou recusadas.',
                ]);
            }

            if ($validated['status'] === 'confirmada') {
                $occupiedSeats = $session->enrollments()
                    ->whereIn('status', ['pendente', 'confirmada'])
                    ->where('id', '!=', $lockedEnrollment->getKey())
                    ->count();

                if ($occupiedSeats >= $session->max_students) {
                    throw ValidationException::withMessages([
                        'enrollment' => 'Não há vagas disponíveis para confirmar esta inscrição.',
                    ]);
                }
            }

            $lockedEnrollment->update(['status' => $validated['status']]);
        });

        return redirect()
            ->route('monitor.sessions.show', $mentorshipSession)
            ->with('status', $validated['status'] === 'confirmada'
                ? 'Inscrição aprovada.'
                : 'Inscrição recusada.');
    }

    public function storeAttendance(Request $request, MentorshipSession $mentorshipSession): RedirectResponse
    {
        $validated = $request->validate([
            'attended_ids' => ['nullable', 'array'],
            'attended_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $attendedIds = collect($validated['attended_ids'] ?? [])->map(
            fn (int|string $id): int => (int) $id,
        );

        DB::transaction(function () use ($request, $mentorshipSession, $attendedIds): void {
            $session = MentorshipSession::query()
                ->lockForUpdate()
                ->findOrFail($mentorshipSession->getKey());

            Gate::forUser($request->user())->authorize('manageAttendance', $session);

            if ($session->status !== 'aberta' || ! $this->sessionHasStarted($session)) {
                throw ValidationException::withMessages([
                    'attendance' => 'A presença só pode ser registrada quando a monitoria começar.',
                ]);
            }

            $confirmedIds = $session->enrollments()
                ->where('status', 'confirmada')
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn (int|string $id): int => (int) $id);

            if ($attendedIds->diff($confirmedIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'attendance' => 'A lista de presença contém inscrições que não estão confirmadas nesta sessão.',
                ]);
            }

            $session->enrollments()
                ->where('status', 'confirmada')
                ->update(['attended' => false]);

            if ($attendedIds->isNotEmpty()) {
                $session->enrollments()
                    ->whereIn('id', $attendedIds)
                    ->update(['attended' => true]);
            }

        });

        return redirect()
            ->route('monitor.sessions.show', $mentorshipSession)
            ->with('status', 'Presenças registradas.');
    }

    public function closeSession(Request $request, MentorshipSession $mentorshipSession): RedirectResponse
    {
        DB::transaction(function () use ($request, $mentorshipSession): void {
            $session = MentorshipSession::query()
                ->lockForUpdate()
                ->findOrFail($mentorshipSession->getKey());

            Gate::forUser($request->user())->authorize('manageAttendance', $session);

            if ($session->status !== 'aberta' || ! $this->sessionHasStarted($session)) {
                throw ValidationException::withMessages([
                    'session' => 'A monitoria só pode ser encerrada depois de começar.',
                ]);
            }

            $session->enrollments()
                ->where('status', 'confirmada')
                ->update(['status' => 'concluida']);

            $session->enrollments()
                ->where('status', 'pendente')
                ->update(['status' => 'recusada']);

            $session->update(['status' => 'encerrada']);
        });

        return redirect()
            ->route('monitor.sessions.show', $mentorshipSession)
            ->with('status', 'Monitoria encerrada. As avaliações estão liberadas para os alunos presentes.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedSessionData(
        Request $request,
        bool $creating,
        ?MentorshipSession $session = null,
    ): array {
        $requiresFutureDate = $creating || ($session !== null && $session->status === 'aberta');
        $dateRules = ['required', 'date'];

        if ($requiresFutureDate) {
            $dateRules[] = 'after_or_equal:today';
        }

        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'date' => $dateRules,
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'max_students' => ['required', 'integer', 'min:1'],
        ]);

        if (
            $requiresFutureDate
            && $data['date'] === today()->toDateString()
            && $data['start_time'] <= now()->format('H:i')
        ) {
            throw ValidationException::withMessages([
                'start_time' => 'Para hoje, informe um horário de início no futuro.',
            ]);
        }

        return $data;
    }

    private function ensureSessionAcceptsEnrollmentDecisions(MentorshipSession $session): void
    {
        if ($session->status !== 'aberta' || $this->sessionHasStarted($session)) {
            throw ValidationException::withMessages([
                'session' => 'Esta sessão não está mais aceitando alterações de inscrições.',
            ]);
        }
    }

    private function sessionHasStarted(MentorshipSession $session): bool
    {
        return Carbon::parse($session->date.' '.$session->start_time)->isPast();
    }
}
