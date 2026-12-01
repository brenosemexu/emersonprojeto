@extends('layouts.coordinator')

@section('title', 'Dashboard da coordenação')

@section('content')
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Coordenação</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Visão geral</h1>
            <p class="mt-2 text-slate-600">Indicadores do portal de monitorias escolares.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('coordinator.subjects.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Gerir Disciplinas
            </a>
            <a href="{{ route('coordinator.announcements.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Publicar Novo Aviso
            </a>
        </div>
    </div>

    <section class="grid gap-5 md:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Monitorias neste mês</p>
            <p class="mt-3 text-4xl font-bold tracking-tight text-slate-900">{{ $sessionsThisMonth }}</p>
            <p class="mt-2 text-sm text-slate-500">{{ now()->translatedFormat('F Y') }}</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Taxa de presença</p>
            <p class="mt-3 text-4xl font-bold tracking-tight text-slate-900">{{ number_format($attendanceRate, 1, ',', '.') }}%</p>
            <p class="mt-2 text-sm text-slate-500">{{ $attendedCount }} presenças em {{ $completedCount }} inscrições concluídas</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Disciplinas com procura</p>
            <p class="mt-3 text-4xl font-bold tracking-tight text-slate-900">{{ $popularSubjects->count() }}</p>
            <p class="mt-2 text-sm text-slate-500">Com pelo menos uma inscrição registrada</p>
        </article>
    </section>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Disciplinas mais procuradas</h2>
                <p class="mt-1 text-sm text-slate-600">Classificação pelo total de inscrições registradas.</p>
            </div>
            <a href="{{ route('coordinator.announcements.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                Gerenciar mural de avisos →
            </a>
        </div>

        @if ($popularSubjects->isEmpty())
            <p class="mt-6 rounded-xl border border-dashed border-slate-300 px-5 py-8 text-center text-sm text-slate-600">
                Ainda não há inscrições para calcular a procura por disciplina.
            </p>
        @else
            @php($maxSubjectEnrollments = max(1, (int) $popularSubjects->max('enrollments_count')))
            <ol class="mt-6 space-y-5">
                @foreach ($popularSubjects as $subject)
                    <li>
                        <div class="mb-2 flex items-center justify-between gap-4 text-sm">
                            <span class="font-semibold text-slate-800">{{ $subject->name }}</span>
                            <span class="text-slate-500">{{ $subject->enrollments_count }} {{ $subject->enrollments_count === 1 ? 'inscrição' : 'inscrições' }}</span>
                        </div>
                        <progress
                            class="block h-2.5 w-full overflow-hidden rounded-full accent-indigo-600"
                            value="{{ $subject->enrollments_count }}"
                            max="{{ $maxSubjectEnrollments }}"
                            aria-label="{{ $subject->name }}: {{ $subject->enrollments_count }} inscrições"
                        >{{ $subject->enrollments_count }} de {{ $maxSubjectEnrollments }}</progress>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endsection
