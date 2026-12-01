@extends('layouts.coordinator')

@section('title', 'Gerir disciplinas')

@section('content')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Coordenação</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Gerir Disciplinas</h1>
            <p class="mt-2 text-slate-600">Cadastre e mantenha as matérias disponíveis para as monitorias.</p>
        </div>
        <a href="{{ route('coordinator.subjects.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Nova disciplina
        </a>
    </div>

    @if ($subjects->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="text-lg font-semibold text-slate-900">Nenhuma disciplina cadastrada</h2>
            <p class="mt-2 text-sm text-slate-600">Adicione uma matéria para disponibilizá-la nas sessões de monitoria.</p>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Disciplina</th>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Descrição</th>
                            <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Sessões</th>
                            <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($subjects as $subject)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">{{ $subject->name }}</td>
                                <td class="min-w-64 px-5 py-4 text-sm text-slate-600">{{ $subject->description }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $subject->mentorship_sessions_count }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('coordinator.subjects.edit', $subject) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                            Editar
                                        </a>
                                        @if ((int) $subject->mentorship_sessions_count === 0)
                                            <form method="POST" action="{{ route('coordinator.subjects.destroy', $subject) }}" onsubmit="return confirm('Excluir esta disciplina?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                                    Excluir
                                                </button>
                                            </form>
                                        @else
                                            <span class="inline-flex items-center rounded-lg px-3 py-2 text-xs font-medium text-slate-500">Em uso</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection