@extends('layouts.coordinator')

@section('title', 'Mural de avisos')

@section('content')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Coordenação</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Mural de avisos</h1>
            <p class="mt-2 text-slate-600">Avisos publicados ficam disponíveis na página inicial.</p>
        </div>
        <a href="{{ route('coordinator.announcements.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Criar aviso
        </a>
    </div>

    @if ($announcements->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-semibold text-slate-900">O mural está vazio</h2>
            <p class="mt-2 text-sm text-slate-600">Crie um aviso para compartilhar informações com a comunidade escolar.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($announcements as $announcement)
                <article class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-lg font-bold text-slate-900">{{ $announcement->title }}</h2>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $announcement->published_at->isFuture() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $announcement->published_at->isFuture() ? 'Agendado' : 'Publicado' }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-500">{{ $announcement->published_at->format('d/m/Y H:i') }}</p>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $announcement->content }}</p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <a href="{{ route('coordinator.announcements.edit', $announcement) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Editar
                        </a>
                        <form method="POST" action="{{ route('coordinator.announcements.destroy', $announcement) }}" onsubmit="return confirm('Remover este aviso do mural?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                Remover
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $announcements->links() }}
        </div>
    @endif
@endsection
