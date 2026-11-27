<x-guest-layout>
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Entrar no portal</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Senha" />
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">Manter conectado</span>
            </label>
        </div>

        <div class="mt-6 flex items-center justify-between gap-4">
            @if (Route::has('password.request'))
                <a class="text-sm text-indigo-700 underline hover:text-indigo-900" href="{{ route('password.request') }}">
                    Esqueceu a senha?
                </a>
            @else
                <a class="text-sm text-indigo-700 underline hover:text-indigo-900" href="{{ route('register') }}">
                    Criar conta
                </a>
            @endif

            <x-primary-button>Entrar</x-primary-button>
        </div>
    </form>
</x-guest-layout>
