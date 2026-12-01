<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Subject::class);

        return view('coordinator.subjects.index', [
            'subjects' => Subject::query()
                ->withCount('mentorshipSessions')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Subject::class);

        return view('coordinator.subjects.create', ['subject' => new Subject]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Subject::class);

        Subject::query()->create($this->validatedData($request));

        return redirect()
            ->route('coordinator.subjects.index')
            ->with('status', 'Disciplina criada.');
    }

    public function edit(Subject $subject): View
    {
        Gate::authorize('update', $subject);

        return view('coordinator.subjects.edit', ['subject' => $subject]);
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        Gate::authorize('update', $subject);

        $subject->update($this->validatedData($request, $subject));

        return redirect()
            ->route('coordinator.subjects.index')
            ->with('status', 'Disciplina atualizada.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        Gate::authorize('delete', $subject);

        if ($subject->mentorshipSessions()->exists()) {
            return redirect()
                ->route('coordinator.subjects.index')
                ->with('error', 'Esta disciplina possui sessões vinculadas e não pode ser excluída.');
        }

        $subject->delete();

        return redirect()
            ->route('coordinator.subjects.index')
            ->with('status', 'Disciplina excluída.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects', 'name')->ignore($subject?->id),
            ],
            'description' => ['required', 'string'],
        ]);
    }
}