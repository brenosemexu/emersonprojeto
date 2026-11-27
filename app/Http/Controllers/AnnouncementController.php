<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('coordinator.announcements.index', ['announcements' => $announcements]);
    }

    public function create(): View
    {
        return view('coordinator.announcements.create', [
            'announcement' => new Announcement,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::query()->create($this->validatedData($request));

        return redirect()
            ->route('coordinator.announcements.index')
            ->with('status', 'Aviso salvo no mural.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('coordinator.announcements.edit', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validatedData($request));

        return redirect()
            ->route('coordinator.announcements.index')
            ->with('status', 'Aviso atualizado.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()
            ->route('coordinator.announcements.index')
            ->with('status', 'Aviso removido do mural.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'published_at' => ['required', 'date'],
        ]);
    }
}
