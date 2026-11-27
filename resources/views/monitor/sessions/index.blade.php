@extends('layouts.monitor')

@section('title', 'Sessões de monitoria')

@section('content')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Painel do monitor</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Sessões de monitoria</h1>
            <p class="mt-2 text-slate-600">Cadastre horários e acompanhe os pedidos de inscrição.</p>
        </div>
        <a href="{{ route('monitor.sessions.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            Cadastrar sessão
        </a>
    </div>

    @if ($sessions->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-semibold text-slate-900">Nenhuma sessão cadastrada</h2>
            <p class="mt-2 text-sm text-slate-600">Crie uma sessão para que os alunos possam se inscrever.</p>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sessions as $session)
                @php
                    $statusClasses = match ($session->status) {
                        'aberta' => 'bg-emerald-50 text-emerald-700',
                        'cancelada' => 'bg-rose-50 text-rose-700',
                        default => 'bg-slate-100 text-slate-700',
                    };
                @endphp
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $session->subject->name }}</span>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ ucfirst($session->status) }}</span>
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $session->title }}</h2>
                    @if (auth()->user()->role === 'coordenador')
                        <p class="mt-1 text-sm text-slate-500">Monitor(a): {{ $session->monitor->name }}</p>
                    @endif
                    <p class="mt-3 text-sm text-slate-600">
                        {{ \Illuminate\Support\Carbon::parse($session->date)->format('d/m/Y') }}
                        · {{ substr($session->start_time, 0, 5) }}–{{ substr($session->end_time, 0, 5) }}
                        · {{ $session->location }}
                    </p>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ $session->active_enrollments_count }} de {{ $session->max_students }} vagas ocupadas
                    </p>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        <a href="{{ route('monitor.sessions.show', $session) }}" class="inline-flex flex-1 items-center justify-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Inscritos e presenças
                        </a>
                        <a href="{{ route('monitor.sessions.edit', $session) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Editar
                        </a>
                        @if ($session->enrollments_count === 0)
                            <form method="POST" action="{{ route('monitor.sessions.destroy', $session) }}" onsubmit="return confirm('Excluir esta sessão?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                    Excluir
                                </button>
                            </form>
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
