@php $hideNav = true; @endphp
@extends('shared_layouts.student')

@section('title', 'Quiz Submission Summary')

@section('content')
    <!-- Resolve attempt submission status, violation logs, and answer totals -->
    @php
        $activeQuiz = $quiz ?? ($attempt->quiz ?? null);
        $subjectTitle = $activeQuiz->subject->subject_name ?? ($activeQuiz->title ?? 'Quiz');
        $maxViolations = (int) ($activeQuiz->max_violation ?? 3);
        $violationCount = (int) ($attempt->violation_count ?? 0);
        $isAutoSubmitted = ($attempt->status ?? '') === 'auto_submitted';

        $totalQuestions = (int) ($activeQuiz->number_of_questions ?? ($totalQuestions ?? 0));
        $answeredCount = (int) ($answeredCount ?? 0);
        $scoreValue = (int) ($attempt->score ?? 0);
        $totalPoints = (int) ($attempt->total_points ?? 0);
        $submittedAt = isset($attempt->submitted_at)
            ? \Carbon\Carbon::parse($attempt->submitted_at)->format('g:i A')
            : now()->format('g:i A');

        $violationList = collect($violations ?? []);
        $dashboardUrl = Route::has('student.dashboard') ? route('student.dashboard') : url('/student/dashboard');
        $quizzesUrl = Route::has('student.quizzes') ? route('student.quizzes') : url('/student/quizzes');
        $profileUrl = Route::has('student.profile') ? route('student.profile') : $dashboardUrl;
    @endphp

    <!-- ============================================================ -->
    <!--     QUIZ AUTO-SUBMITTED (RESPONSIVE: MOBILE & DESKTOP)       -->
    <!-- ============================================================ -->

    <div class="max-w-2xl mx-auto space-y-6">

        <!-- Top Dark Green Header -->
        <div class="bg-[#11422d] text-white px-6 py-4 rounded-2xl shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/quizguard-logo.webp') }}" alt="DWCC QuizGuard Logo"
                    class="w-8 h-8 rounded-lg object-cover shadow-xs shrink-0 bg-[#0f3422]">
                <span class="text-xs font-bold tracking-wider uppercase text-white">DWCC QUIZGUARD</span>
            </div>
            <span
                class="text-xs {{ $isAutoSubmitted ? 'text-rose-300' : 'text-emerald-300' }} font-semibold uppercase tracking-wider">
                {{ $isAutoSubmitted ? 'Exam Terminated' : 'Exam Submitted' }}
            </span>
        </div>

        <!-- Main Alert Container -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-6 text-center">

            <!-- Status Icon Badge -->
            <div class="w-16 h-16 rounded-full mx-auto flex items-center justify-center text-2xl font-bold shadow-xs border-4 {{ $isAutoSubmitted ? 'bg-rose-50 border-rose-100 text-rose-500' : 'bg-emerald-50 border-emerald-100 text-emerald-600' }}">
                {!! $isAutoSubmitted ? '&#9888;' : '&check;' !!}
            </div>

            <!-- Alert Title & Subtitle -->
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                    {{ $isAutoSubmitted ? 'Quiz submitted automatically' : 'Quiz submitted successfully' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5 max-w-md mx-auto">
                    @if ($isAutoSubmitted)
                        @if ($violationCount > $maxViolations)
                            You exceeded the limit of <strong>{{ $maxViolations }} violations</strong>, so your quiz attempt was automatically submitted and locked.
                        @else
                            Your quiz attempt was automatically submitted because your time limit expired or the quiz closed.
                        @endif
                    @else
                        Your answers have been recorded and locked. Review your attempt summary and proctoring status below.
                    @endif
                </p>
            </div>

            <!-- Two Columns on Tablet/Desktop for Details & Logs -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                <!-- 1. Summary Details Card -->
                <div
                    class="bg-slate-50 p-5 rounded-2xl border border-slate-200/70 text-xs divide-y divide-slate-200/60 flex flex-col justify-between">
                    <div>
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5">Attempt Summary</h2>
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-500">Quiz / Subject</span>
                            <span class="font-bold text-slate-800 text-right">{{ $subjectTitle }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Score</span>
                            <span class="font-bold text-[#11422d]">{{ $scoreValue }} / {{ $totalPoints }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Questions answered</span>
                            <span class="font-bold text-slate-800">{{ $answeredCount }} of {{ $totalQuestions }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Total Violations</span>
                            <span class="font-bold {{ $violationCount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ $violationCount }} of {{ $maxViolations }}
                            </span>
                        </div>
                    </div>
                    <div class="pt-2.5 flex items-center justify-between">
                        <span class="text-slate-500">Submitted at</span>
                        <span class="font-bold text-slate-800">{{ $submittedAt }}</span>
                    </div>
                </div>

                <!-- 2. Violation Log Audit Card -->
                <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200/70 text-left space-y-2.5">
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Violation log</h2>

                    <!-- Render recorded violation log entries or clean status -->
                    @if ($violationList->isNotEmpty())
                        <div class="divide-y divide-slate-200/60 text-xs">
                            @foreach ($violationList as $log)
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-medium">
                                        {{ $log->occurred_at ? \Carbon\Carbon::parse($log->occurred_at)->format('g:i A') : 'Recorded' }}
                                    </span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100/70 text-rose-700 border border-rose-200">
                                        {{ $log->violation_type }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-200/60 p-4 text-center">
                            <p class="text-xs font-semibold text-emerald-800">0 violations recorded</p>
                            <p class="text-[11px] text-emerald-700/80 mt-0.5">Clean proctoring session verified.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Render submitted answer review when enabled by teacher -->
            @if (($activeQuiz->allow_review ?? false) && isset($reviewAnswers) && $reviewAnswers->isNotEmpty())
                <div class="text-left space-y-3 pt-2">
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Answer Review</h2>
                    <div class="divide-y divide-slate-200/70 bg-slate-50 rounded-2xl border border-slate-200/70 px-5">
                        @foreach ($reviewAnswers as $idx => $ans)
                            <div class="py-3.5 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-900">Q{{ $idx + 1 }}.
                                        {{ $ans->question_text }}</span>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0 {{ $ans->is_correct ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $ans->is_correct ? 'Correct' : 'Wrong' }}
                                    </span>
                                </div>
                                <p class="text-slate-600">
                                    Your answer: <strong
                                        class="text-slate-900">{{ $ans->formatted_student_answer ?? ($ans->student_answer ?: '—') }}</strong>
                                    @if (!$ans->is_correct)
                                        &bull; Correct answer: <strong
                                            class="text-emerald-700">{{ $ans->formatted_correct_answer ?? $ans->correct_answers }}</strong>
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Retake Appeal Card for Auto-Submitted Attempts -->
            @if ($isAutoSubmitted)
                <div class="text-left bg-slate-50 border border-slate-200/80 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Retake Appeal</h2>
                        @if ($attempt->appeal_status === 'pending')
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">Pending
                                Review</span>
                        @elseif ($attempt->appeal_status === 'approved')
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">Approved</span>
                        @elseif ($attempt->appeal_status === 'rejected')
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-100 text-rose-700">Rejected</span>
                        @endif
                    </div>

                    @if (empty($attempt->appeal_status))
                        <p class="text-xs text-slate-500">
                            Did this happen due to a power outage or sudden internet disconnection? Submit an appeal to ask
                            your teacher for a retake.
                        </p>
                        <form method="POST" action="{{ url('/student/attempts/' . $attempt->attempt_id . '/appeal') }}"
                            class="space-y-2.5 text-xs">
                            @csrf
                            <select name="appeal_category" required
                                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                                <option value="">Select reason...</option>
                                <option value="Power Outage">Power Outage</option>
                                <option value="Internet / Wi-Fi Disconnection">Internet / Wi-Fi Disconnection</option>
                                <option value="Device / Browser Crash">Device / Browser Crash</option>
                                <option value="Other">Other</option>
                            </select>
                            <textarea name="appeal_details" rows="2" maxlength="500" required placeholder="Briefly explain what happened..."
                                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs focus:border-[#11422d] focus:outline-none"></textarea>
                            <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#11422d] hover:bg-[#0d3423] text-white font-bold text-xs transition cursor-pointer">
                                Submit Appeal to Teacher
                            </button>
                        </form>
                    @elseif ($attempt->appeal_status === 'pending')
                        <p class="text-xs text-slate-600 break-words break-all"><strong>Your reason:</strong> {{ $attempt->appeal_reason }}</p>
                        <p class="text-[11px] text-slate-400">Submitted
                            {{ $attempt->appeal_submitted_at?->format('M d, g:i A') }} &bull; Waiting for teacher decision.
                        </p>
                    @elseif ($attempt->appeal_status === 'approved')
                        <p class="text-xs text-emerald-800 font-semibold">
                            Your teacher approved a retake until
                            <strong>{{ $attempt->retake_until?->format('M d, Y g:i A') }}</strong>.
                        </p>
                        @if ($attempt->teacher_remarks)
                            <p class="text-xs text-slate-600"><strong>Teacher note:</strong>
                                {{ $attempt->teacher_remarks }}</p>
                        @endif
                        @if ($attempt->retake_until && now()->lte($attempt->retake_until))
                            <a href="{{ url('/student/quizzes/' . $attempt->quiz_id . '/instructions') }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                                Start Retake &rarr;
                            </a>
                        @endif
                    @elseif ($attempt->appeal_status === 'rejected')
                        <p class="text-xs text-rose-700 font-semibold">Your retake appeal was declined.</p>
                        @if ($attempt->teacher_remarks)
                            <p class="text-xs text-slate-600"><strong>Teacher note:</strong>
                                {{ $attempt->teacher_remarks }}</p>
                        @endif
                    @endif
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <a href="{{ $profileUrl }}"
                    class="flex-1 py-3.5 bg-[#11422d] hover:bg-[#0d3423] text-white font-bold text-xs sm:text-sm rounded-xl transition shadow-xs">
                    {{ Route::has('student.profile') ? 'View Result & Profile' : 'Back to Dashboard' }}
                </a>
                <a href="{{ $quizzesUrl }}" class="flex-1 py-3.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs sm:text-sm rounded-xl transition shadow-xs">
                    Back to Quizzes
                </a>
            </div>

        </div>

    </div>
@endsection
