<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\MentorshipSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->limit(10)
            ->get();

        $upcomingSessions = MentorshipSession::query()
            ->where('status', 'aberta')
            ->whereDate('date', '>=', today())
            ->whereRaw(
                'mentorship_sessions.max_students > (
                    SELECT COUNT(*)
                    FROM enrollments
                    WHERE enrollments.mentorship_session_id = mentorship_sessions.id
                    AND enrollments.status IN (?, ?)
                )',
                ['pendente', 'confirmada'],
            )
            ->with(['subject', 'monitor'])
            ->withCount([
                'enrollments as occupied_seats_count' => fn (Builder $query) => $query
                    ->whereIn('status', ['pendente', 'confirmada']),
            ])
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(6)
            ->get();

        return view('home', [
            'announcements' => $announcements,
            'upcomingSessions' => $upcomingSessions,
        ]);
    }
}
