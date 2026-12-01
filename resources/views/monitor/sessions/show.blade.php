@extends('layouts.monitor')

@section('title', $mentorshipSession->title)

@section('content')
    <div class="mb-8">
        <a href="{{ route('monitor.sessions.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Voltar às sessões</a>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">{{ $mentorshipSession->subject->name }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $mentorshipSession->title }}</h1>
                <p class="mt-2 text-slate-600">
                    {{ \Illuminate\Support\Carbon::parse($mentorshipSession->date)->format('d/m/Y') }}
                    · {{ substr($mentorshipSession->start_time, 0, 5) }}–{{ substr($mentorshipSession->end_time, 0, 5) }}
                    · {{ $mentorshipSession->location }}
                </p>
            </div>
            <a href="{{ route('monitor.sessions.edit', $mentorshipSession) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Editar sessão
            </a>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Inscritos</h2>
                <p class="mt-1 text-sm text-slate-600">Gerencie os pedidos e consulte o status de cada aluno.</p>
            </div>
            <p class="text-sm font-medium text-slate-600">
                {{ $mentorshipSession->enrollments->whereIn('status', ['pendente', 'confirmada'])->count() }}
                de {{ $mentorshipSession->max_students }} vagas ocupadas
            </p>
        </div>

        @if ($mentorshipSession->enrollments->isEmpty())
            <div class="mt-6 rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center text-sm text-slate-600">
                Ainda não há inscrições para esta sessão.
            </div>
        @else
            <div class="mt-5 divide-y divide-slate-100">
                @foreach ($mentorshipSession->enrollments->where('status', 'pendente') as $enrollment)
                    <div class="flex flex-col gap-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $enrollment->student->name }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $enrollment->student->matricula }} · {{ $enrollment->student->turma }}</p>
                            <span class="mt-2 inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Pendente</span>
                        </div>
                        @if ($mentorshipSession->status === 'aberta' && !$canTakeAttendance)
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('monitor.sessions.enrollments.update', [$mentorshipSession, $enrollment]) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="confirmada">
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                        Confirmar
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('monitor.sessions.enrollments.update', [$mentorshipSession, $enrollment]) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="recusada">
                                    <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                        Recusar
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach

            </div>
        @endif

        @if ($canTakeAttendance)
            <div class="border-t border-slate-100 py-5">
                <h3 class="font-semibold text-slate-900">Marcar presença</h3>
                <p class="mt-1 text-sm text-slate-600">Marque os alunos presentes e salve antes de encerrar a monitoria.</p>

                <form method="POST" action="{{ route('monitor.sessions.attendance.store', $mentorshipSession) }}" class="mt-4">
                    @csrf
                    @method('PUT')
                    @forelse ($mentorshipSession->enrollments->where('status', 'confirmada') as $enrollment)
                        <label class="flex items-center gap-3 border-t border-slate-100 py-3">
                            <input type="checkbox" name="attended_ids[]" value="{{ $enrollment->id }}" @checked($enrollment->attended)
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ $enrollment->student->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $enrollment->student->matricula }} · {{ $enrollment->student->turma }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="mt-3 text-sm text-slate-500">Não há inscrições confirmadas para registrar.</p>
                    @endforelse
                    <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                        Salvar presença
                    </button>
                </form>

                <form method="POST" action="{{ route('monitor.sessions.close', $mentorshipSession) }}" class="mt-3" onsubmit="return confirm('Encerrar a monitoria e liberar as avaliações dos alunos presentes?')">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                        Encerrar Monitoria
                    </button>
                </form>
            </div>
        @elseif ($mentorshipSession->status === 'aberta')
            <div class="border-t border-slate-100 py-5">
                <h3 class="font-semibold text-slate-900">Inscrições confirmadas</h3>
                @forelse ($mentorshipSession->enrollments->where('status', 'confirmada') as $enrollment)
                    <div class="flex items-center justify-between border-t border-slate-100 py-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $enrollment->student->name }}</p>
                            <p class="text-xs text-slate-500">{{ $enrollment->student->matricula }} · {{ $enrollment->student->turma }}</p>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Confirmada</span>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Ainda não há inscrições confirmadas.</p>
                @endforelse
            </div>
        @endif

        @foreach ($mentorshipSession->enrollments->whereIn('status', ['recusada', 'concluida']) as $enrollment)
            <div class="flex items-center justify-between gap-3 border-t border-slate-100 py-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $enrollment->student->name }}</p>
                    <p class="text-xs text-slate-500">{{ $enrollment->student->matricula }} · {{ $enrollment->student->turma }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $enrollment->status === 'concluida' ? 'bg-slate-100 text-slate-700' : 'bg-rose-50 text-rose-700' }}">
                    {{ ucfirst($enrollment->status) }}@if ($enrollment->status === 'concluida') · {{ $enrollment->attended ? 'Presente' : 'Ausente' }}@endif
                </span>
            </div>
        @endforeach
    </section>
@endsection
