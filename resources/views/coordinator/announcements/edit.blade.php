@extends('layouts.coordinator')

@section('title', 'Editar aviso')

@section('content')
    <div class="mb-8">
        <a href="{{ route('coordinator.announcements.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Voltar ao mural</a>
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">Editar aviso</h1>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('coordinator.announcements._form', [
            'action' => route('coordinator.announcements.update', $announcement),
            'method' => 'PUT',
            'submitLabel' => 'Salvar alterações',
        ])
    </div>
@endsection
