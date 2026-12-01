<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Painel da coordenação') · Portal de Monitorias</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <a href="{{ route('coordinator.dashboard') }}" class="text-lg font-bold tracking-tight text-indigo-700">
                Portal de Monitorias
            </a>
            <nav class="flex flex-wrap items-center gap-3 text-sm font-medium">
                <a href="{{ route('coordinator.dashboard') }}" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">
                    Dashboard
                </a>
                <a href="{{ route('coordinator.subjects.index') }}" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">
                    Disciplinas
                </a>
                <a href="{{ route('coordinator.announcements.index') }}" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">
                    Mural de avisos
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

        @if (session('error'))
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Confira os dados informados.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
