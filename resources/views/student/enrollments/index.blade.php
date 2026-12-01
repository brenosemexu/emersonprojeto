@extends('layouts.student')

@section('title', 'Minhas monitorias')

@section('content')
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Área do aluno</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Minhas monitorias</h1>
        <p class="mt-2 max-w-2xl text-slate-600">Acompanhe as inscrições e cancele aquelas que ainda estão pendentes ou confirmadas.</p>
    </div>

    @if ($enrollments->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-semibold text-slate-900">Você ainda não se inscreveu</h2>
            <p class="mt-2 text-sm text-slate-600">Explore o catálogo para encontrar uma monitoria.</p>
            <a href="{{ route('student.mentorships.index') }}" class="mt-5 inline-flex rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Ver catálogo
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($enrollments as $enrollment)
                @php
                    $session = $enrollment->mentorshipSession;
                    $feedback = $enrollment->feedbacks->first();
                    $canReview = $enrollment->status === 'concluida' && $enrollment->attended;
                    $statusClasses = match ($enrollment->status) {
                        'confirmada' => 'bg-emerald-50 text-emerald-700',
                        'recusada' => 'bg-rose-50 text-rose-700',
                        'concluida' => 'bg-slate-100 text-slate-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                    $statusLabel = match ($enrollment->status) {
                        'pendente' => 'Pendente',
                        'confirmada' => 'Confirmada',
                        'concluida' => 'Concluída',
                        'recusada' => 'Recusada',
                        default => ucfirst($enrollment->status),
                    };
                @endphp
                <article class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $session->subject->name }}</span>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $statusLabel }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-slate-900">{{ $session->title }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ \Illuminate\Support\Carbon::parse($session->date)->format('d/m/Y') }}
                            · {{ substr($session->start_time, 0, 5) }}–{{ substr($session->end_time, 0, 5) }}
                            · {{ $session->location }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500">Monitor(a): {{ $session->monitor->name }}</p>

                        @if ($canReview)
                            <section class="mt-5 border-t border-slate-100 pt-4">
                                @if ($feedback)
                                    <h3 class="text-sm font-semibold text-slate-900">Avaliação enviada</h3>
                                    <p class="mt-1 text-sm text-amber-700" aria-label="Nota {{ $feedback->rating }} de 5 estrelas">
                                        {{ str_repeat('★', $feedback->rating) }}{{ str_repeat('☆', 5 - $feedback->rating) }}
                                        <span class="ml-1 text-slate-600">{{ $feedback->rating }}/5</span>
                                    </p>
                                    @if ($feedback->comment)
                                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $feedback->comment }}</p>
                                    @endif
                                @else
                                    <h3 class="text-sm font-semibold text-slate-900">Avaliar Monitoria</h3>
                                    <form method="POST" action="{{ route('student.enrollments.feedback.store', $enrollment) }}" class="mt-3 space-y-3">
                                        @csrf
                                        <fieldset>
                                            <legend class="text-sm font-medium text-slate-700">Nota</legend>
                                            <div class="mt-2 flex flex-wrap gap-3">
                                                @for ($rating = 1; $rating <= 5; $rating++)
                                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-sm text-slate-700">
                                                        <input type="radio" name="rating" value="{{ $rating }}" required @checked((string) old('rating') === (string) $rating) class="border-slate-300 text-amber-500 focus:ring-amber-500">
                                                        <span class="text-amber-600" aria-hidden="true">{{ str_repeat('★', $rating) }}</span>
                                                        <span class="sr-only">{{ $rating }} {{ $rating === 1 ? 'estrela' : 'estrelas' }}</span>
                                                    </label>
                                                @endfor
                                            </div>
                                            @error('rating') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                                        </fieldset>
                                        <div>
                                            <label for="comment-{{ $enrollment->id }}" class="block text-sm font-medium text-slate-700">Comentário (opcional)</label>
                                            <textarea id="comment-{{ $enrollment->id }}" name="comment" rows="2" maxlength="2000" class="mt-1.5 w-full rounded-lg border-slate-300 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('comment') }}</textarea>
                                            @error('comment') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
                                        </div>
                                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                            Enviar avaliação
                                        </button>
                                    </form>
                                @endif
                            </section>
                        @endif
                    </div>

                    @if (in_array($enrollment->status, ['pendente', 'confirmada'], true))
                        <form method="POST" action="{{ route('student.enrollments.destroy', $enrollment) }}" class="shrink-0" onsubmit="return confirm('Deseja cancelar esta inscrição?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 sm:w-auto">
                                Cancelar inscrição
                            </button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $enrollments->links() }}
        </div>
    @endif
@endsection
