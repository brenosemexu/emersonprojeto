<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Painel do monitor') · Portal de Monitorias</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <a href="{{ route('monitor.sessions.index') }}" class="text-lg font-bold tracking-tight text-indigo-700">
                Portal de Monitorias
            </a>
            <nav class="flex flex-wrap items-center gap-3 text-sm font-medium">
                <a href="{{ route('monitor.sessions.index') }}" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">
                    Minhas sessões
                </a>
                <a href="{{ route('monitor.sessions.create') }}" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">
                    Cadastrar sessão
                </a>
                <span class="border-l border-slate-200 pl-4 text-slate-500">{{ auth()->user()->name }}</span>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @foreach (['session', 'enrollment', 'attendance'] as $errorKey)
            @if ($errors->has($errorKey))
                <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ $errors->first($errorKey) }}
                </div>
            @endif
        @endforeach

        @yield('content')
    </main>
</body>
</html>
