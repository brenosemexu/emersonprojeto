@extends('layouts.coordinator')

@section('title', 'Editar disciplina')

@section('content')
    <div class="mb-8">
        <a href="{{ route('coordinator.subjects.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Voltar às disciplinas</a>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900">Editar disciplina</h1>
    </div>

    <section class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('coordinator.subjects._form', [
            'action' => route('coordinator.subjects.update', $subject),
            'method' => 'PUT',
            'submitLabel' => 'Salvar alterações',
        ])
    </section>
@endsection