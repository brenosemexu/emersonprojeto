<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight text-indigo-700">
            Portal de Monitorias
        </a>

        <nav class="flex flex-wrap items-center gap-3 text-sm font-semibold" aria-label="Navegação principal">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                    Painel
                </a>
                <span class="text-slate-600">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-slate-700 hover:bg-slate-50">
                        Sair
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-slate-700 hover:bg-slate-50">
                    Entrar
                </a>
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                    Criar Conta
                </a>
            @endauth
        </nav>
    </div>
</header>
