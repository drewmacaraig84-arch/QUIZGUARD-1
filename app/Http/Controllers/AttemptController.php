<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attempt;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\ViolationLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;

class AttemptController extends Controller
{
    // Display quiz rules and instructions before starting
    public function instructions($quizId)
    {
        $quiz = Quiz::with(['subject', 'section'])->where('quiz_id', $quizId)->firstOrFail();
        $studentId = (int) (Auth::id() ?? 0);

        if (!$this->isStudentEnrolledInQuiz($quiz, $studentId)) {
            $sectionLabel = $quiz->section?->section_name ?? 'this section';
            return redirect('/student/quizzes')->with(
                'error',
                'You are not enrolled in ' . $sectionLabel . ' for "' . $quiz->title . '". Please ask your teacher to enroll you.'
            );
        }

        $hasRetake      = self::hasActiveApprovedRetake($quiz, $studentId);
        $effectiveClose = self::getEffectiveClosingAt($quiz, $studentId);

        if ((!$hasRetake && $quiz->status !== 'active') || ($effectiveClose && now()->gt($effectiveClose))) {
            return redirect('/student/quizzes')->with('error', 'This quiz is already closed.');
        }

        return view('student.instructions', [
            'quiz' => $quiz,
        ]);
    }

    // Start a new quiz attempt or resume ongoing
    public function start(Request $request, $quizId)
    {
        $now       = now();
        $user      = Auth::user();
        $studentId = (int) ($user->user_id ?? $user->id ?? 0);
        $quiz = Quiz::with(['subject', 'section'])->where('quiz_id', $quizId)->firstOrFail();

        self::finalizeExpiredAttemptsForStudent($studentId);

        $hasRetake      = self::hasActiveApprovedRetake($quiz, $studentId);
        $effectiveClose = self::getEffectiveClosingAt($quiz, $studentId);

        if (!$hasRetake && $quiz->status !== 'active') {
            return back()->with('error', 'This quiz is currently inactive.');
        }

        if ($hasRetake && (($quiz->subject && $quiz->subject->status !== 'active') || ($quiz->section && $quiz->section->status !== 'active'))) {
            return back()->with('error', 'This subject or section is inactive.');
        }

        if (!$hasRetake && $quiz->open_at && $now->lt($quiz->open_at)) {
            return back()->with('error', 'This quiz is not open yet.');
        }

        if ($effectiveClose && $now->gt($effectiveClose)) {
            return back()->with('error', 'This quiz has already closed.');
        }

        // Block quiz attempt if student is not enrolled.
        if (!$this->isStudentEnrolledInQuiz($quiz, $studentId)) {
            $sectionLabel = $quiz->section?->section_name ?? 'this section';
            return redirect('/student/quizzes')->with(
                'error',
                'You are not enrolled in ' . $sectionLabel . ' for "' . $quiz->title . '". Please contact your teacher to be enrolled.'
            );
        }

        // Resume any unfinished attempt for this quiz
        $ongoing = Attempt::where('quiz_id', $quiz->quiz_id)
            ->where('student_id', $studentId)
            ->where('status', 'in_progress')
            ->first();

        if ($ongoing) {
            return redirect('/student/attempts/' . $ongoing->attempt_id);
        }

        $usedAttempts = Attempt::where('quiz_id', $quiz->quiz_id)
            ->where('student_id', $studentId)
            ->count();

        $approvedRetakes = Attempt::where('quiz_id', $quiz->quiz_id)
            ->where('student_id', $studentId)
            ->where('appeal_status', 'approved')
            ->count();

        $effectiveAllowed = $quiz->attempts_allowed ? ((int) $quiz->attempts_allowed + $approvedRetakes) : 0;

        if ($effectiveAllowed > 0 && $usedAttempts >= $effectiveAllowed) {
            return back()->with('error', 'You have reached the maximum allowed attempts for this quiz.');
        }

        $questions   = QuestionController::getQuizQuestions($quiz);
        $totalPoints = $questions->sum('points');

        $attempt = Attempt::create([
            'quiz_id'         => $quiz->quiz_id,
            'student_id'      => $studentId,
            'started_at'      => $now,
            'score'           => 0,
            'total_points'    => $totalPoints,
            'status'          => 'in_progress',
            'violation_count' => 0,
        ]);

        return redirect('/student/attempts/' . $attempt->attempt_id);
    }

    // Render active exam room with saved student answers
    public function show($attemptId)
    {
        $attempt = Attempt::with('quiz.subject')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->firstOrFail();

        if ($attempt->status !== 'in_progress') {
            return redirect('/student/attempts/' . $attempt->attempt_id . '/result');
        }

        $quiz = $attempt->quiz;
        $studentId      = (int) Auth::id();
        $hasRetake      = $quiz ? self::hasActiveApprovedRetake($quiz, $studentId) : false;
        $effectiveClose = $quiz ? self::getEffectiveClosingAt($quiz, $studentId) : null;
        $totalTimeSec = (int) (($quiz->time_limit_min ?? 30) * 60);

        // Compute exact elapsed seconds from started_at timestamp
        $startedAt = $attempt->started_at ? \Carbon\Carbon::parse($attempt->started_at) : now();
        $elapsedSec = max(0, (int) now()->diffInSeconds($startedAt));
        $remainingSec = max(0, $totalTimeSec - $elapsedSec);

        if ($effectiveClose) {
            $untilCloseSec = max(0, (int) now()->diffInSeconds($effectiveClose, false));
            $remainingSec  = min($remainingSec, $untilCloseSec);
        }

        // Auto-submit if quiz closed or deactivated early without retake.
        if ($quiz && ((!$hasRetake && $quiz->status !== 'active') || ($effectiveClose && now()->gt($effectiveClose)))) {
            $this->finalizeAttempt($attempt, 'auto_submitted');
            return redirect('/student/attempts/' . $attempt->attempt_id . '/result');
        }

        // Auto-submit if time limit already expired
        if ($quiz && $quiz->time_limit_min && $remainingSec <= 0) {
            $this->finalizeAttempt($attempt, 'auto_submitted');
            return redirect('/student/attempts/' . $attempt->attempt_id . '/result');
        }

        $questions = QuestionController::getQuizQuestions($quiz);
        $answers   = DB::table('student_answers')
            ->where('attempt_id', $attempt->attempt_id)
            ->get();

        return view('student.exam', [
            'attempt'      => $attempt,
            'quiz'         => $quiz,
            'questions'    => $questions,
            'answers'      => $answers,
            'remainingSec' => $remainingSec,
        ]);
    }

    // Validate current password and update user password hash
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|confirmed',
        ], [
            'current_password.required' => 'Please enter your current password.',
            'new_password.required'     => 'Please enter a new password.',
            'new_password.confirmed'    => 'New password and confirmation do not match.',
        ]);

        $missing = $this->getMissingPasswordRequirements($request->new_password);
        if (!empty($missing)) {
            return back()->withErrors([
                'new_password' => 'New password is missing: ' . implode(', ', $missing) . '.',
            ]);
        }

        $user = Auth::user();

        // Verify current password unless user just completed OTP verification
        $skipCurrentCheck = session('prompt_password_change') && $request->current_password === '••••••••';
        if (!$skipCurrentCheck && !Hash::check($request->current_password, $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $wasFirstTime = !$user->password_changed;

        // Mark password as changed after first-time update.
        User::where('user_id', $user->user_id)->update([
            'password_hash'    => Hash::make($request->new_password),
            'password_changed' => true,
        ]);

        // Clear verification prompt flag after saving password
        session()->forget('prompt_password_change');

        ActivityLog::record($user->school_id_num, $user->role, 'PASSWORD_CHANGED', 'Changed own password');

        if ($wasFirstTime) {
            return redirect('/student/dashboard')->with('success', 'Your password has been updated. Welcome to DWCC QuizGuard!');
        }

        return back()->with('success', 'Your password has been updated successfully.');
    }

    // Validate password complexity against SQL safe character whitelist
    private function getMissingPasswordRequirements(string $password): array
    {
        $missing        = [];
        $allowedSpecial = '!@#$%^&()_+?.,';

        if (strlen($password) < 8) {
            $missing[] = 'at least 8 characters';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $missing[] = '1 capital letter';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $missing[] = '1 number';
        }
        if (!preg_match('/[!@#$%^&()_+?.,]/', $password)) {
            $missing[] = '1 allowed special character (' . $allowedSpecial . ')';
        }
        if ($password !== '' && !preg_match('/^[A-Za-z0-9!@#$%^&()_+?.,]+$/', $password)) {
            $missing[] = 'only SQL-safe allowed characters (no spaces, quotes, or ; - =)';
        }

        return $missing;
    }

    // Save or update student answer during active attempt
    public function saveAnswer(Request $request, $attemptId)
    {
        $request->validate([
            'question_id'    => 'required|integer',
            'student_answer' => 'nullable|string',
        ]);

        $attempt = Attempt::with('quiz')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->where('status', 'in_progress')
            ->firstOrFail();

        $question = Question::where('question_id', $request->question_id)
            ->where('bank_id', $attempt->quiz->bank_id)
            ->firstOrFail();

        $studentAnswer = trim((string) $request->student_answer);
        $isCorrect     = $this->isAnswerCorrect($question, $studentAnswer);

        $existing = DB::table('student_answers')
            ->where('attempt_id', $attempt->attempt_id)
            ->where('question_id', $question->question_id)
            ->first();

        if ($existing) {
            DB::table('student_answers')
                ->where('answer_id', $existing->answer_id)
                ->update([
                    'student_answer' => $studentAnswer,
                    'is_correct'     => $isCorrect ? 1 : 0,
                    'answered_at'    => now(),
                    'updated_at'     => now(),
                ]);
        } else {
            DB::table('student_answers')->insert([
                'attempt_id'     => $attempt->attempt_id,
                'question_id'    => $question->question_id,
                'student_answer' => $studentAnswer,
                'is_correct'     => $isCorrect ? 1 : 0,
                'answered_at'    => now(),
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        return response()->json(['saved' => true]);
    }

    // Ensure all quiz questions are answered before manual submit
    public function submit(Request $request, $attemptId)
    {
        $attempt = Attempt::with('quiz')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->firstOrFail();

        if ($attempt->status === 'in_progress') {
            $totalQuestions = QuestionController::getQuizQuestions($attempt->quiz)->count();
            $answeredCount  = DB::table('student_answers')
                ->where('attempt_id', $attempt->attempt_id)
                ->where('student_answer', '!=', '')
                ->count();

            if ($totalQuestions > 0 && $answeredCount < $totalQuestions) {
                return redirect('/student/attempts/' . $attempt->attempt_id)
                    ->with('error', 'Please answer all ' . $totalQuestions . ' questions before submitting your quiz.');
            }

            $this->finalizeAttempt($attempt, 'submitted');
        }

        return redirect('/student/attempts/' . $attempt->attempt_id . '/result');
    }

    // Display submission summary, score, and violation audit
    public function result($attemptId)
    {
        $attempt = Attempt::with('quiz.subject')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->firstOrFail();

        $violations = ViolationLog::where('attempt_id', $attempt->attempt_id)
            ->orderBy('occurred_at')
            ->get();

        $answeredCount = DB::table('student_answers')
            ->where('attempt_id', $attempt->attempt_id)
            ->where('student_answer', '!=', '')
            ->count();

        $reviewAnswers = collect();
        if (self::canReviewAttemptAnswers($attempt)) {
            $reviewAnswers = DB::table('student_answers')
                ->join('questions', 'student_answers.question_id', '=', 'questions.question_id')
                ->where('student_answers.attempt_id', $attempt->attempt_id)
                ->select('student_answers.*', 'questions.question_text', 'questions.correct_answers', 'questions.options', 'questions.points')
                ->orderBy('student_answers.answer_id')
                ->get()
                ->map(function ($ans) {
                    $ans->formatted_student_answer = \App\Services\TransmutationService::formatOptionLabel($ans->student_answer, $ans->options);
                    $ans->formatted_correct_answer = \App\Services\TransmutationService::formatOptionLabel($ans->correct_answers, $ans->options);
                    return $ans;
                });
        }

        return view('student.submitted', [
            'attempt'       => $attempt,
            'quiz'          => $attempt->quiz,
            'violations'    => $violations,
            'answeredCount' => $answeredCount,
            'reviewAnswers' => $reviewAnswers,
        ]);
    }

    // Attach reviewable answers for attempts permitting student review
    public function profile()
    {
        self::finalizeExpiredAttemptsForStudent((int) Auth::id());

        $attempts = Attempt::with(['quiz.subject', 'violationLogs'])
            ->where('student_id', Auth::id())
            ->where('status', '!=', 'in_progress')
            ->orderByDesc('submitted_at')
            ->get();

        $reviewMap = [];
        $reviewableAttemptIds = $attempts
            ->filter(fn($a) => self::canReviewAttemptAnswers($a))
            ->pluck('attempt_id');

        if ($reviewableAttemptIds->isNotEmpty()) {
            $answers = DB::table('student_answers')
                ->join('questions', 'student_answers.question_id', '=', 'questions.question_id')
                ->whereIn('student_answers.attempt_id', $reviewableAttemptIds)
                ->select('student_answers.*', 'questions.question_text', 'questions.correct_answers', 'questions.options', 'questions.points')
                ->orderBy('student_answers.answer_id')
                ->get()
                ->map(function ($ans) {
                    $ans->formatted_student_answer = \App\Services\TransmutationService::formatOptionLabel($ans->student_answer, $ans->options);
                    $ans->formatted_correct_answer = \App\Services\TransmutationService::formatOptionLabel($ans->correct_answers, $ans->options);
                    return $ans;
                })
                ->groupBy('attempt_id');

            foreach ($answers as $attId => $rows) {
                $reviewMap[$attId] = $rows->values()->all();
            }
        }

        return view('student.profile', [
            'attempts'  => $attempts,
            'reviewMap' => $reviewMap,
        ]);
    }

    // Regrade saved student answers and finalize attempt score
    public function finalizeAttempt(Attempt $attempt, string $status = 'submitted'): void
    {
        $savedRows = DB::table('student_answers')
            ->where('attempt_id', $attempt->attempt_id)
            ->get();

        $questions = Question::whereIn('question_id', $savedRows->pluck('question_id'))
            ->get()
            ->keyBy('question_id');

        $earnedScore = 0;
        foreach ($savedRows as $row) {
            $question = $questions->get($row->question_id);
            if (!$question) continue;

            $isCorrect = $this->isAnswerCorrect($question, trim((string) $row->student_answer));

            if ((int) $row->is_correct !== ($isCorrect ? 1 : 0)) {
                DB::table('student_answers')
                    ->where('answer_id', $row->answer_id)
                    ->update(['is_correct' => $isCorrect ? 1 : 0]);
            }

            if ($isCorrect) {
                $earnedScore += (int) ($question->points ?? 1);
            }
        }

        $totalPoints = $attempt->total_points > 0
            ? $attempt->total_points
            : QuestionController::getQuizQuestions($attempt->quiz)->sum('points');

        $attempt->update([
            'score'        => (int) $earnedScore,
            'total_points' => (int) $totalPoints,
            'submitted_at' => now(),
            'status'       => $status,
        ]);

        if ($status === 'auto_submitted' && Auth::check()) {
            ActivityLog::record(
                Auth::user()->school_id_num,
                Auth::user()->role,
                'QUIZ_AUTO_SUBMITTED',
                'Attempt ' . $attempt->attempt_id . ' auto-submitted'
            );
        }
    }

    // Match student answer against keys, indices, or values
    private function isAnswerCorrect(Question $question, string $studentAnswer): bool
    {
        if ($studentAnswer === '') {
            return false;
        }

        $rawCorrect = $question->correct_answers;
        $acceptedList = [];

        if (is_array($rawCorrect)) {
            $acceptedList = $rawCorrect;
        } else {
            $decoded = json_decode((string) $rawCorrect, true);
            $acceptedList = is_array($decoded) ? $decoded : [(string) $rawCorrect];
        }

        $options = is_array($question->options)
            ? $question->options
            : json_decode((string) ($question->options ?? ''), true);

        // Expand accepted values to include matching option keys and texts
        $expandedAccepted = [];
        $isIdentification = !is_array($options) || empty($options);

        foreach ($acceptedList as $item) {
            // Split slash-separated answer alternatives for identification items.
            $variants = $isIdentification ? explode('/', (string) $item) : [(string) $item];

            foreach ($variants as $variant) {
                $val = trim($variant);
                if ($val === '') continue;
                $expandedAccepted[] = $val;

                if (is_array($options)) {
                    if (array_key_exists($val, $options)) {
                        $expandedAccepted[] = trim((string) $options[$val]);
                    } elseif (ctype_alpha($val) && strlen($val) === 1) {
                        $letterIdx = ord(strtoupper($val)) - 65;
                        if (array_key_exists($letterIdx, $options)) {
                            $expandedAccepted[] = trim((string) $options[$letterIdx]);
                        }
                    }

                    foreach ($options as $optKey => $optText) {
                        if (strcasecmp(trim((string) $optText), $val) === 0) {
                            $expandedAccepted[] = trim((string) $optKey);
                        }
                    }
                }
            }
        }

        foreach ($expandedAccepted as $accepted) {
            if (strcasecmp($accepted, $studentAnswer) === 0) {
                return true;
            }
        }

        return false;
    }

    // Download student quiz review as formatted PDF file
    public function downloadReviewPdf($attemptId)
    {
        $payload = $this->buildStudentReviewPdfPayload($attemptId);
        $pdf     = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.attempt_pdf', $payload)->setPaper('a4', 'portrait');
        $slug    = preg_replace('/[^A-Za-z0-9_-]/', '_', $payload['attempt']->quiz->title ?? 'quiz_review');

        return $pdf->download($slug . '_review.pdf');
    }

    // Email student quiz review PDF when review allowed
    public function emailReviewPdf($attemptId)
    {
        $user    = Auth::user();
        $payload = $this->buildStudentReviewPdfPayload($attemptId);
        $pdfOut  = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.attempt_pdf', $payload)->setPaper('a4', 'portrait')->output();
        $slug    = preg_replace('/[^A-Za-z0-9_-]/', '_', $payload['attempt']->quiz->title ?? 'quiz_review');

        \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($user, $payload, $pdfOut, $slug) {
            $message->to($user->dwcc_email)
                ->subject('QuizGuard Answer Review: ' . ($payload['attempt']->quiz->title ?? 'Quiz'))
                ->text('Attached is your PDF quiz review.')
                ->attachData($pdfOut, $slug . '_review.pdf', ['mime' => 'application/pdf']);
        });

        return back()->with('success', 'Quiz review PDF sent to ' . $user->dwcc_email . '.');
    }

    // Authorize review access and format answer labels for PDF
    private function buildStudentReviewPdfPayload($attemptId): array
    {
        $attempt = Attempt::with('quiz.subject')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->where('status', '!=', 'in_progress')
            ->firstOrFail();

        abort_if(!self::canReviewAttemptAnswers($attempt), 403, 'Answer review is unavailable for this attempt.');

        $reviewAnswers = DB::table('student_answers')
            ->join('questions', 'student_answers.question_id', '=', 'questions.question_id')
            ->where('student_answers.attempt_id', $attempt->attempt_id)
            ->select('student_answers.*', 'questions.question_text', 'questions.correct_answers', 'questions.options', 'questions.points')
            ->orderBy('student_answers.answer_id')
            ->get()
            ->map(function ($ans) {
                $ans->formatted_student_answer = \App\Services\TransmutationService::formatOptionLabel($ans->student_answer, $ans->options);
                $ans->formatted_correct_answer = \App\Services\TransmutationService::formatOptionLabel($ans->correct_answers, $ans->options);
                return $ans;
            });

        return [
            'attempt'       => $attempt,
            'reviewAnswers' => $reviewAnswers,
            'studentName'   => trim(Auth::user()->first_name . ' ' . Auth::user()->last_name),
            'transmuted'    => \App\Services\TransmutationService::transmute((int) $attempt->score, (int) $attempt->total_points),
        ];
    }

    // Poll quiz closure status and teacher announcements.
    public function liveStatus($attemptId)
    {
        $attempt = Attempt::with('quiz')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->firstOrFail();

        $quiz = $attempt->quiz;
        $resultUrl = url('/student/attempts/' . $attempt->attempt_id . '/result');

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'ended'        => true,
                'redirect_url' => $resultUrl,
            ]);
        }
        $studentId      = (int) Auth::id();
        $hasRetake      = $quiz ? self::hasActiveApprovedRetake($quiz, $studentId) : false;
        $effectiveClose = $quiz ? self::getEffectiveClosingAt($quiz, $studentId) : null;

        $quizClosed = !$quiz
            || (!$hasRetake && $quiz->status !== 'active')
            || ($effectiveClose && now()->gt($effectiveClose));

        $totalTimeSec = (int) (($quiz->time_limit_min ?? 30) * 60);
        $startedAt    = $attempt->started_at ? \Carbon\Carbon::parse($attempt->started_at) : now();
        $elapsedSec   = max(0, (int) now()->diffInSeconds($startedAt));
        $remainingSec = max(0, $totalTimeSec - $elapsedSec);

        if ($effectiveClose) {
            $untilCloseSec = max(0, (int) now()->diffInSeconds($effectiveClose, false));
            $remainingSec  = min($remainingSec, $untilCloseSec);
        }

        if ($quizClosed || ($quiz && $quiz->time_limit_min && $remainingSec <= 0)) {
            $this->finalizeAttempt($attempt, 'auto_submitted');

            return response()->json([
                'ended'        => true,
                'redirect_url' => $resultUrl,
            ]);
        }

        return response()->json([
            'ended'         => false,
            'remaining_sec' => $remainingSec,
            'announcement'  => Cache::get('quiz_live_announcement_' . $quiz->quiz_id),
        ]);
    }

    // Verify student is enrolled in the quiz section.
    private function isStudentEnrolledInQuiz(Quiz $quiz, int $studentId): bool
    {
        if (!$quiz->section_id) {
            return true;
        }

        $pivotTable = Schema::hasTable('section_students') ? 'section_students' : 'section_student';
        if (!Schema::hasTable($pivotTable)) {
            return true;
        }

        return DB::table($pivotTable)
            ->where('section_id', $quiz->section_id)
            ->where('student_id', $studentId)
            ->exists();
    }

    // Compute student closing deadline including approved retake windows.
    public static function getEffectiveClosingAt(Quiz $quiz, int $studentId): ?\Carbon\Carbon
    {
        $retakeUntil = Attempt::where('quiz_id', $quiz->quiz_id)
            ->where('student_id', $studentId)
            ->where('appeal_status', 'approved')
            ->whereNotNull('retake_until')
            ->max('retake_until');

        $quizClose = $quiz->closed_at ? \Carbon\Carbon::parse($quiz->closed_at) : null;
        $retakeClose = $retakeUntil ? \Carbon\Carbon::parse($retakeUntil) : null;

        if ($quizClose && $retakeClose) {
            return $retakeClose->gt($quizClose) ? $retakeClose : $quizClose;
        }

        return $retakeClose ?? $quizClose;
    }

    // Check if student holds an active approved retake.
    public static function hasActiveApprovedRetake(Quiz $quiz, int $studentId): bool
    {
        return Attempt::where('quiz_id', $quiz->quiz_id)
            ->where('student_id', $studentId)
            ->where('appeal_status', 'approved')
            ->where('retake_until', '>=', now())
            ->exists();
    }

    // Finalize expired ongoing attempts when quiz closes or times out.
    public static function finalizeExpiredAttemptsForStudent(int $studentId): void
    {
        if ($studentId <= 0) {
            return;
        }

        $ongoingList = Attempt::with('quiz')
            ->where('student_id', $studentId)
            ->where('status', 'in_progress')
            ->get();

        if ($ongoingList->isEmpty()) {
            return;
        }

        $controller = app(self::class);
        $now = now();

        foreach ($ongoingList as $attempt) {
            $quiz = $attempt->quiz;
            if (!$quiz) {
                $controller->finalizeAttempt($attempt, 'auto_submitted');
                continue;
            }

            $effectiveClose = self::getEffectiveClosingAt($quiz, $studentId);
            $hasRetake      = self::hasActiveApprovedRetake($quiz, $studentId);
            $quizClosed     = ($quiz->status !== 'active' && !$hasRetake)
                || ($effectiveClose && $now->gt($effectiveClose));

            $timeExpired = false;
            if ($quiz->time_limit_min) {
                $startedAt   = $attempt->started_at ? \Carbon\Carbon::parse($attempt->started_at) : $now;
                $elapsedSec  = max(0, (int) $now->diffInSeconds($startedAt));
                $timeExpired = $elapsedSec >= ((int) $quiz->time_limit_min * 60);
            }

            if ($quizClosed || $timeExpired) {
                $controller->finalizeAttempt($attempt, 'auto_submitted');
            }
        }
    }

    // Submit retake appeal for an auto-submitted quiz attempt.
    public function submitAppeal(Request $request, $attemptId)
    {
        $request->validate([
            'appeal_category' => 'required|string|max:60',
            'appeal_details'  => 'required|string|max:500',
        ]);

        $attempt = Attempt::with('quiz')
            ->where('attempt_id', $attemptId)
            ->where('student_id', Auth::id())
            ->where('status', 'auto_submitted')
            ->firstOrFail();

        if (!empty($attempt->appeal_status)) {
            return back()->with('error', 'An appeal has already been submitted for this attempt.');
        }

        $reason = trim($request->appeal_category) . ': ' . trim($request->appeal_details);

        $attempt->update([
            'appeal_status'       => 'pending',
            'appeal_reason'       => $reason,
            'appeal_submitted_at' => now(),
        ]);

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'RETAKE_APPEAL_SUBMITTED',
            'Submitted retake appeal for quiz: ' . ($attempt->quiz->title ?? $attempt->quiz_id)
        );

        return back()->with('success', 'Your retake appeal has been sent to your teacher for review.');
    }

    // Allow answer review only for finished manual submissions.
    public static function canReviewAttemptAnswers(Attempt $attempt): bool
    {
        return (bool) ($attempt->quiz->allow_review ?? false)
            && $attempt->status === 'submitted'
            && empty($attempt->appeal_status);
    }
}
