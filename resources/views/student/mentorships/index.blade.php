@extends('layouts.student')

@section('title', 'Catálogo de monitorias')

@section('content')
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Área do aluno</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Encontre uma monitoria</h1>
        <p class="mt-2 max-w-2xl text-slate-600">Filtre por disciplina, data ou turno e reserve sua vaga.</p>
    </div>

    <form method="GET" action="{{ route('student.mentorships.index') }}" class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="block text-sm font-medium text-slate-700">
                Disciplina
                <select name="subject_id" class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todas as disciplinas</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(($filters['subject_id'] ?? '') == $subject->id)>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="block text-sm font-medium text-slate-700">
                Data
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" min="{{ today()->toDateString() }}"
                    class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </label>

            <label class="block text-sm font-medium text-slate-700">
                Turno
                <select name="shift" class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos os turnos</option>
                    <option value="manha" @selected(($filters['shift'] ?? '') === 'manha')>Manhã (antes das 12h)</option>
                    <option value="tarde" @selected(($filters['shift'] ?? '') === 'tarde')>Tarde (12h às 18h)</option>
                    <option value="noite" @selected(($filters['shift'] ?? '') === 'noite')>Noite (a partir das 18h)</option>
                </select>
            </label>

            <div class="flex items-end gap-3">
                <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Filtrar
                </button>
                <a href="{{ route('student.mentorships.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Limpar
                </a>
            </div>
        </div>
        @if ($errors->has('subject_id') || $errors->has('date') || $errors->has('shift'))
            <p role="alert" class="mt-3 text-sm text-rose-700">Confira os filtros informados.</p>
        @endif
    </form>

    @if ($sessions->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-semibold text-slate-900">Nenhuma monitoria encontrada</h2>
            <p class="mt-2 text-sm text-slate-600">Tente alterar os filtros ou volte mais tarde para ver novos horários.</p>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sessions as $session)
                @php
                    $remainingSeats = max(0, $session->max_students - $session->active_enrollments_count);
                    $alreadyEnrolled = in_array($session->id, $enrolledSessionIds);
                @endphp
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $session->subject->name }}</span>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $remainingSeats > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $remainingSeats }} {{ $remainingSeats === 1 ? 'vaga' : 'vagas' }}
                        </span>
                    </div>

                    <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $session->title }}</h2>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $session->description }}</p>

                    <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Data e horário</dt>
                            <dd class="text-right font-medium text-slate-800">
                                {{ \Illuminate\Support\Carbon::parse($session->date)->format('d/m/Y') }},
                                {{ substr($session->start_time, 0, 5) }}–{{ substr($session->end_time, 0, 5) }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Local</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $session->location }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Monitor(a)</dt>
                            <dd class="text-right font-medium text-slate-800">{{ $session->monitor->name }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5">
                        @if ($alreadyEnrolled)
                            <a href="{{ route('student.enrollments.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                                Inscrição registrada · ver minhas monitorias
                            </a>
                        @elseif ($remainingSeats > 0)
                            <form method="POST" action="{{ route('student.mentorships.enroll', $session) }}">
                                @csrf
                                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Inscrever-se
                                </button>
                            </form>
                        @else
                            <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-500">
                                Vagas esgotadas
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $sessions->links() }}
        </div>
    @endif
@endsection
