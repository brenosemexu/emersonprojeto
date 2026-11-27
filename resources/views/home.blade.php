@extends('layouts.app')

@section('title', 'Portal de Monitorias Escolares')

@section('content')
    <main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <section class="rounded-3xl bg-indigo-700 px-6 py-10 text-white sm:px-10 sm:py-14">
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-indigo-200">Comunidade escolar</p>
            <h1 class="mt-3 max-w-3xl text-3xl font-bold tracking-tight sm:text-4xl">Aprender junto faz a diferença.</h1>
            <p class="mt-4 max-w-2xl text-indigo-100">Encontre apoio nas disciplinas, compartilhe conhecimento e acompanhe as novidades do portal de monitorias.</p>
        </section>

        <section class="mt-12">
            <div class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Fique por dentro</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Mural de avisos</h2>
            </div>

            @if ($announcements->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-sm text-slate-600">
                    Não há avisos publicados no momento.
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($announcements as $announcement)
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <p class="text-sm font-medium text-indigo-600">{{ $announcement->published_at->format('d/m/Y H:i') }}</p>
                            <h3 class="mt-2 text-lg font-bold text-slate-900">{{ $announcement->title }}</h3>
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $announcement->content }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="mt-12" aria-labelledby="upcoming-sessions-heading">
            <div class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Aprenda com apoio</p>
                <h2 id="upcoming-sessions-heading" class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                    Próximas Monitorias Disponíveis
                </h2>
                <p class="mt-2 text-sm text-slate-600">Confira os próximos horários abertos que ainda têm vagas.</p>
            </div>

            @if ($upcomingSessions->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-sm text-slate-600">
                    Não há monitorias abertas com vagas disponíveis no momento.
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($upcomingSessions as $session)
                        @php($remainingSeats = $session->max_students - $session->occupied_seats_count)

                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                                    {{ $session->subject->name }}
                                </span>
                                <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                    {{ $remainingSeats }} {{ $remainingSeats === 1 ? 'vaga' : 'vagas' }}
                                </span>
                            </div>

                            <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $session->title }}</h3>
                            <p class="mt-2 text-sm text-slate-600">Monitor: {{ $session->monitor->name }}</p>
                            <time
                                class="mt-4 text-sm font-medium text-slate-700"
                                datetime="{{ $session->date }}T{{ $session->start_time }}"
                            >
                                {{ \Illuminate\Support\Carbon::parse($session->date)->format('d/m/Y') }}
                                · {{ \Illuminate\Support\Str::substr($session->start_time, 0, 5) }}–{{ \Illuminate\Support\Str::substr($session->end_time, 0, 5) }}
                            </time>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
@endsection
