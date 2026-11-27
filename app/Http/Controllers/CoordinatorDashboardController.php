<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\MentorshipSession;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CoordinatorDashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $sessionsThisMonth = MentorshipSession::query()
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->count();

        $popularSubjects = DB::table('subjects')
            ->leftJoin('mentorship_sessions', 'subjects.id', '=', 'mentorship_sessions.subject_id')
            ->leftJoin('enrollments', 'mentorship_sessions.id', '=', 'enrollments.mentorship_session_id')
            ->select('subjects.id', 'subjects.name')
            ->selectRaw('COUNT(enrollments.id) AS enrollments_count')
            ->groupBy('subjects.id', 'subjects.name')
            ->havingRaw('COUNT(enrollments.id) > 0')
            ->orderByDesc('enrollments_count')
            ->orderBy('subjects.name')
            ->limit(5)
            ->get();

        $completedEnrollments = Enrollment::query()->where('status', 'concluida');
        $completedCount = (clone $completedEnrollments)->count();
        $attendedCount = (clone $completedEnrollments)->where('attended', true)->count();

        return view('coordinator.dashboard', [
            'sessionsThisMonth' => $sessionsThisMonth,
            'popularSubjects' => $popularSubjects,
            'completedCount' => $completedCount,
            'attendedCount' => $attendedCount,
            'attendanceRate' => $completedCount === 0
                ? 0
                : round(($attendedCount / $completedCount) * 100, 1),
        ]);
    }
}
