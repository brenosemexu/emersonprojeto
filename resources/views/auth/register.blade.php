<x-guest-layout>
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Criar conta de aluno</h1>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="name" value="Nome completo" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="matricula" value="Matrícula" />
            <x-text-input id="matricula" class="mt-1 block w-full" type="text" name="matricula" :value="old('matricula')" required autocomplete="off" />
            <x-input-error :messages="$errors->get('matricula')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="turma" value="Turma (opcional)" />
            <x-text-input id="turma" class="mt-1 block w-full" type="text" name="turma" :value="old('turma')" autocomplete="organization-title" />
            <x-input-error :messages="$errors->get('turma')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="E-mail" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Senha" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Confirmar senha" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 flex items-center justify-between gap-4">
            <a class="text-sm text-indigo-700 underline hover:text-indigo-900" href="{{ route('login') }}">
                Já tem conta? Entrar
            </a>
            <x-primary-button>Criar Conta</x-primary-button>
        </div>
    </form>
</x-guest-layout>
