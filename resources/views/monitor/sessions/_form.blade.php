<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="subject_id" class="block text-sm font-medium text-slate-700">Disciplina</label>
        <select id="subject_id" name="subject_id" required class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Selecione uma disciplina</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected(old('subject_id', $mentorshipSession->subject_id) == $subject->id)>
                    {{ $subject->name }}
                </option>
            @endforeach
        </select>
        @error('subject_id') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="title" class="block text-sm font-medium text-slate-700">Título</label>
        <input id="title" name="title" type="text" maxlength="255" required value="{{ old('title', $mentorshipSession->title) }}"
            class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        @error('title') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-slate-700">Descrição</label>
        <textarea id="description" name="description" rows="4" required class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $mentorshipSession->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="date" class="block text-sm font-medium text-slate-700">Data</label>
            <input id="date" name="date" type="date" required
                @if (!$mentorshipSession->exists || $mentorshipSession->status === 'aberta') min="{{ today()->toDateString() }}" @endif
                value="{{ old('date', $mentorshipSession->date) }}"
                class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('date') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="location" class="block text-sm font-medium text-slate-700">Sala ou laboratório</label>
            <input id="location" name="location" type="text" maxlength="255" required value="{{ old('location', $mentorshipSession->location) }}"
                class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('location') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="start_time" class="block text-sm font-medium text-slate-700">Início</label>
            <input id="start_time" name="start_time" type="time" required value="{{ old('start_time', $mentorshipSession->start_time ? substr($mentorshipSession->start_time, 0, 5) : '') }}"
                class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('start_time') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="end_time" class="block text-sm font-medium text-slate-700">Término</label>
            <input id="end_time" name="end_time" type="time" required value="{{ old('end_time', $mentorshipSession->end_time ? substr($mentorshipSession->end_time, 0, 5) : '') }}"
                class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('end_time') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="max_students" class="block text-sm font-medium text-slate-700">Limite de vagas</label>
            <input id="max_students" name="max_students" type="number" min="1" required value="{{ old('max_students', $mentorshipSession->max_students) }}"
                class="mt-1.5 w-full rounded-lg border-slate-300 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('max_students') <p class="mt-1 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ route('monitor.sessions.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Cancelar
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ $submitLabel }}
        </button>
    </div>
</form>
