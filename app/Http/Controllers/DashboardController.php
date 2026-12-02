<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Quiz;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use App\Models\ViolationLog;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    // admin: live numbers taken from the real tables
    public function admin()
    {
        // is the database answering, and how fast? (a real measurement)
        $start = microtime(true);
        try {
            DB::select('select 1');
            $dbOk = true;
        } catch (\Exception $e) {
            $dbOk = false;
        }
        $dbMs = round((microtime(true) - $start) * 1000);

        $since = now()->subDay();

        // last 24 hours in 12 blocks of 2 hours (oldest first): failed logins + violations
        $chart = [];
        for ($i = 11; $i >= 0; $i--) {
            $end  = now()->subHours($i * 2);
            $from = $end->copy()->subHours(2);

            $events = ActivityLog::where('action', 'LOGIN_FAILED')
                ->where('created_at', '>', $from)->where('created_at', '<=', $end)->count()
                + ViolationLog::where('occurred_at', '>', $from)->where('occurred_at', '<=', $end)->count();

            $chart[] = ['label' => $end->format('g A'), 'events' => $events];
        }

        // bar height as a percentage of the biggest bar (max 85% so the number fits above it)
        $max = max(1, max(array_column($chart, 'events')));
        foreach ($chart as $k => $bar) {
            $chart[$k]['height'] = max(2, round($bar['events'] / $max * 85));
        }

        return view('admin.dashboard', [
            // totals
            'students'   => User::where('role', 'student')->where('status', 'active')->count(),
            'teachers'   => User::where('role', 'teacher')->where('status', 'active')->count(),
            'subjects'   => Subject::where('status', 'active')->count(),
            'quizzes'    => Quiz::where('status', 'active')->count(),
            'attempts'   => Attempt::count(),
            'violations' => ViolationLog::count(),

            // live numbers
            'activeSessions' => Attempt::where('status', 'in_progress')->count(),
            'failedLogins'   => ActivityLog::where('action', 'LOGIN_FAILED')->where('created_at', '>=', $since)->count(),
            'violations24'   => ViolationLog::where('occurred_at', '>=', $since)->count(),
            'dbOk'           => $dbOk,
            'dbMs'           => $dbMs,
            'mailer'         => config('mail.default'),

            // chart and table
            'chart'      => $chart,
            'chartTotal' => array_sum(array_column($chart, 'events')),
            'recent'     => ActivityLog::with('user')
                ->whereIn('action', ['LOGIN_FAILED', 'QUIZ_AUTO_SUBMITTED'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
            'checkedAt'  => now()->format('M d, g:i A'),
        ]);
    }

    // teacher: counts for the teacher own work
    public function teacher()
    { // attempts that belong to the teacher's quizzes
        $myAttempts = Attempt::whereHas('quiz', fn($q) => $q->where('teacher_id', Auth::id()));

        // same attempts as a list of ids, used to find the teacher's violations
        $myAttemptIds = Attempt::whereHas('quiz', fn($q) => $q->where('teacher_id', Auth::id()))->select('attempt_id');

        return view('teacher.dashboard', [
            'banks'    => QuestionBank::where('teacher_id', Auth::id())->where('status', 'active')->count(),
            'quizzes'  => Quiz::where('teacher_id', Auth::id())->where('status', 'active')->count(),
            'attempts' => (clone $myAttempts)->count(),
            'flagged'  => (clone $myAttempts)->where('violation_count', '>', 0)->count(),

            // new: today's numbers
            'submissionsToday' => (clone $myAttempts)->where('status', '!=', 'in_progress')->whereDate('submitted_at', today())->count(),
            'violationsToday'  => ViolationLog::whereIn('attempt_id', $myAttemptIds)->whereDate('occurred_at', today())->count(),

            // Order open quizzes closing soonest first, then scheduled, then closed.
            'quizList' => (function () {
                $nowStr = now()->format('Y-m-d H:i:s');

                return Quiz::with(['subject', 'section'])
                    ->where('teacher_id', Auth::id())
                    ->where('status', 'active')
                    ->orderByRaw("CASE
                        WHEN (open_at IS NULL OR open_at <= ?) AND (closed_at IS NULL OR closed_at >= ?) THEN 0
                        WHEN open_at > ? THEN 1
                        ELSE 2
                    END ASC", [$nowStr, $nowStr, $nowStr])
                    ->orderByRaw("CASE WHEN (closed_at IS NULL OR closed_at >= ?) THEN COALESCE(closed_at, '9999-12-31') ELSE '9999-12-31' END ASC", [$nowStr])
                    ->orderByDesc('closed_at')
                    ->orderByDesc('quiz_id')
                    ->limit(5)
                    ->get();
            })(),

            'recentViolations' => ViolationLog::with('attempt.student', 'attempt.quiz')
                ->whereIn('attempt_id', $myAttemptIds)
                ->orderBy('occurred_at', 'desc')
                ->limit(5)
                ->get(),
        ]);
    }

    // student: open quizzes, finished attempts, unfinished attempt
    public function student()
    {
        $now       = now();
        $user      = Auth::user();
        $studentId = (int) ($user->user_id ?? $user->id ?? 0);

        AttemptController::finalizeExpiredAttemptsForStudent($studentId);

        // Retrieve enrolled section IDs for the authenticated student
        $pivotTable = Schema::hasTable('section_students') ? 'section_students' : 'section_student';
        $sectionIds = Schema::hasTable($pivotTable)
            ? DB::table($pivotTable)->where('student_id', $studentId)->pluck('section_id')
            : collect();

        // Load completed attempts with quiz details for summary
        $finishedAttempts = Attempt::with(['quiz.subject'])
            ->where('student_id', $studentId)
            ->where('status', '!=', 'in_progress')
            ->orderByDesc('submitted_at')
            ->get();

        $usedQuizCounts = Attempt::where('student_id', $studentId)
            ->select('quiz_id', DB::raw('count(*) as count'))
            ->groupBy('quiz_id')
            ->pluck('count', 'quiz_id');

        $approvedRetakes = Attempt::where('student_id', $studentId)
            ->where('appeal_status', 'approved')
            ->get()
            ->groupBy('quiz_id');

        // Fetch active quizzes or active personal retake windows.
        $activeQuizzes = Quiz::with('subject')
            ->whereIn('section_id', $sectionIds)
            ->orderBy('closed_at')
            ->get()
            ->filter(function ($quiz) use ($now, $usedQuizCounts, $approvedRetakes) {
                $retakeRows    = $approvedRetakes->get($quiz->quiz_id, collect());
                $approvedCount = $retakeRows->count();
                $activeRetake  = $retakeRows->contains(fn($r) => $r->retake_until && $r->retake_until->gte($now));

                $isNormallyOpen = $quiz->status === 'active' && (!$quiz->open_at || $quiz->open_at->lte($now)) && (!$quiz->closed_at || $quiz->closed_at->gte($now));

                if (!$isNormallyOpen && !$activeRetake) {
                    return false;
                }

                $used    = $usedQuizCounts->get($quiz->quiz_id, 0);
                $allowed = $quiz->attempts_allowed ? ((int) $quiz->attempts_allowed + $approvedCount) : 0;
                return $allowed === 0 || $used < $allowed;
            });

        // Calculate overall average percentage from score and points
        $percentages = $finishedAttempts
            ->filter(fn($attempt) => $attempt->total_points > 0)
            ->map(fn($attempt) => ($attempt->score / $attempt->total_points) * 100);

        $averageScore    = $percentages->isNotEmpty() ? round($percentages->avg()) : 0;
        $totalViolations = $finishedAttempts->sum('violation_count');

        return view('student.dashboard', [
            'quizzes'               => $activeQuizzes,
            'openQuizzes'           => $activeQuizzes->count(),
            'activeQuizzesCount'    => $activeQuizzes->count(),
            'finished'              => $finishedAttempts->count(),
            'completedQuizzesCount' => $finishedAttempts->count(),
            'ongoing'               => Attempt::with('quiz')
                ->where('student_id', $studentId)
                ->where('status', 'in_progress')
                ->first(),
            'recentAttempts'        => $finishedAttempts->take(5),
            'averageScore'          => $averageScore,
            'integrityStatus'       => $totalViolations > 0 ? 'Flagged' : 'Clear',
        ]);
    }
}
