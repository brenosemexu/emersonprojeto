@extends('layouts.monitor')

@section('title', 'Cadastrar sessão')

@section('content')
    <div class="mb-8">
        <a href="{{ route('monitor.sessions.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← Voltar às sessões</a>
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">Cadastrar sessão</h1>
        <p class="mt-2 text-slate-600">Informe a disciplina, o local, o horário e o limite de vagas.</p>
    </div>

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('monitor.sessions._form', [
            'action' => route('monitor.sessions.store'),
            'method' => 'POST',
            'submitLabel' => 'Criar sessão',
        ])
    </div>
@endsection
