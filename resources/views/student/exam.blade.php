@php $hideNav = true; @endphp
@extends('shared_layouts.student')

@section('title', $quiz->title ?? ($attempt->quiz->title ?? 'Exam Room'))

@section('content')
    <!-- Resolve active attempt, quiz metadata, questions, and answers -->
    @php
        $activeQuiz = $quiz ?? ($attempt->quiz ?? null);
        $attemptId = $attempt->attempt_id ?? null;
        $quizTitle = $activeQuiz->title ?? 'Exam';
        $subjectLabel = $activeQuiz->subject->subject_code ?? ($activeQuiz->subject->subject_name ?? 'Exam Mode');
        $maxViolations = (int) ($activeQuiz->max_violation ?? 3);
        $violationCount = (int) ($attempt->violation_count ?? 0);
        $questionList = collect($questions ?? []);
        $totalQuestions = $questionList->count();
        $savedAnswers = collect($answers ?? [])->mapWithKeys(fn($ans) => [$ans->question_id => $ans->student_answer]);
        $quizzesUrl = Route::has('student.quizzes') ? route('student.quizzes') : url('/student/quizzes');
        $remainingSec = (int) ($remainingSec ?? 1800);
    @endphp

    <!-- ============================================================ -->
    <!--     ACTIVE EXAM ROOM (RESPONSIVE: MOBILE & DESKTOP)          -->
    <!-- ============================================================ -->

    @push('styles')
        <style>
            .exam-no-select {
                -webkit-user-select: none;
                -moz-user-select: none;
                user-select: none;
                -webkit-touch-callout: none;
            }

            @media print {
                body {
                    display: none !important;
                }
            }
        </style>
    @endpush

<div id="examWorkspace" class="opacity-0 pointer-events-none select-none transition-opacity duration-150">
    <!-- Top Dedicated Exam Header (Desktop & Mobile) -->
    <div class="bg-[#11422d] text-white px-6 py-4 rounded-2xl shadow-sm flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/quizguard-logo.webp') }}" alt="DWCC QuizGuard Logo" class="w-9 h-9 rounded-xl object-cover shadow-xs shrink-0 bg-[#0f3422]">
            <div>
                <span class="text-xs font-black tracking-wider uppercase text-white block leading-tight">DWCC QUIZGUARD</span>
                <p class="text-[10px] text-emerald-200 font-semibold uppercase tracking-wider">{{ $quizTitle }} &bull;
                    {{ $subjectLabel }}</p>
            </div>
        </div>

        <!-- Center Exam Indicators (Visible on tablet/desktop) -->
        <div class="hidden md:flex items-center gap-4">
            <div class="flex items-center gap-2 bg-white/10 px-3.5 py-1.5 rounded-xl border border-white/10 text-xs">
                <span class="text-emerald-200">Progress:</span>
                <span id="desktopProgressText" class="font-bold text-white">Question 1 of
                    {{ max(1, $totalQuestions) }}</span>
            </div>

            <div
                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-100 font-bold text-xs">
                <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span id="desktopTimerText">--:-- left</span>
            </div>
        </div>

        <span
            class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-200 bg-white/10 px-3 py-1.5 rounded-xl border border-white/10">
            Proctored Session
        </span>
    </div>

    <!-- Main Exam Body: 2-Column on Desktop, 1-Column on Mobile -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- LEFT COLUMN: Question & Answer (8 cols on desktop) -->
        <div class="lg:col-span-8 space-y-5">

            <!-- Mobile-Only Progress & Countdown Row -->
            <div class="flex md:hidden items-center justify-between">
                <div>
                    <h1 id="mobileProgressText" class="text-base font-extrabold text-slate-900 tracking-tight">Question 1 of
                        {{ max(1, $totalQuestions) }}</h1>
                    <p class="text-xs text-slate-500">{{ $quizTitle }}</p>
                </div>

                <!-- Mobile Timer Badge -->
                <div
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200/60 text-emerald-800 font-bold text-xs shadow-xs">
                    <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span id="mobileTimerText">--:-- left</span>
                </div>
            </div>

            <!-- Live Anti-Cheat Active Pill -->
            <div
                class="bg-emerald-50/80 border border-emerald-200/70 px-4 py-2.5 rounded-2xl flex items-center justify-between text-xs font-semibold text-emerald-800">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Anti-cheat monitoring is active</span>
                </div>
                <span id="saveStatusText" class="text-[11px] font-normal text-emerald-700 hidden sm:inline">All tabs and
                    answers are audited</span>
            </div>

            <!-- Live Teacher Announcement Banner -->
            <div id="teacherAnnouncementBanner"
                class="hidden bg-emerald-900 text-white px-4 py-3 rounded-2xl shadow-sm flex items-start justify-between gap-3">
                <div class="flex items-start gap-2.5 text-xs">
                    <span
                        class="px-2 py-0.5 rounded-full bg-emerald-500/30 text-emerald-100 font-bold uppercase text-[10px] shrink-0 mt-0.5">
                        Announcement
                    </span>
                    <div>
                        <p id="teacherAnnouncementText" class="font-semibold leading-relaxed"></p>
                        <p id="teacherAnnouncementTime" class="text-[10px] text-emerald-200 mt-0.5"></p>
                    </div>
                </div>
                <button type="button" onclick="dismissTeacherAnnouncement()"
                    class="text-emerald-200 hover:text-white font-bold text-base leading-none cursor-pointer">&times;</button>
            </div>

            <div id="redemptionBanner"
                class="hidden bg-amber-50 border border-amber-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-amber-800 flex items-center justify-between">
                <span>Reviewing Skipped Questions — please answer all remaining items to unlock Submit.</span>
                <span id="skippedRemainingBadge" class="px-2.5 py-0.5 rounded-full bg-amber-200/70 text-amber-900">0
                    left</span>
            </div>

            <div id="skipLockBanner"
                class="hidden bg-rose-50 border border-rose-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-rose-700 flex items-center justify-between">
                <span>Skip limit reached (2/2) — You must answer this question before moving on.</span>
                <span class="px-2.5 py-0.5 rounded-full bg-rose-200/70 text-rose-900">Required</span>
            </div>

            <!-- Render question cards dynamically by type and options -->
            @forelse($questionList as $index => $question)
                @php
                    $qId = $question->question_id;
                    $qType = strtolower($question->question_type ?? 'identification');
                    $qOptions = is_array($question->options)
                        ? $question->options
                        : json_decode($question->options ?? '', true) ?? [];
                    $currentValue = $savedAnswers->get($qId, '');
                @endphp
                <div class="question-card bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-xs space-y-5 {{ $index === 0 ? '' : 'hidden' }}"
                    data-index="{{ $index }}" data-question-id="{{ $qId }}">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span
                            class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-50 px-3 py-1 rounded-full">
                            {{ str_replace('_', ' ', ucfirst($qType)) }} &bull; {{ $question->points ?? 1 }}
                            {{ ($question->points ?? 1) == 1 ? 'Point' : 'Points' }}
                        </span>
                        <span class="text-xs text-slate-400">Question {{ $index + 1 }}</span>
                    </div>

                    <!-- Question Text -->
                    <h2 class="exam-no-select sm:text-lg font-bold text-slate-900 leading-snug">
                        {{ $question->question_text }}
                    </h2>

                    <!-- Answer Field -->
                    <div class="space-y-2.5 pt-2">
                        @if (!empty($qOptions))
                            @foreach ($qOptions as $optKey => $optLabel)
                                @php $optionValue = is_string($optKey) ? $optKey : $optLabel; @endphp
                                <label class="exam-no-select flex items-center gap-3 p-3.5 rounded-xl border-2 cursor-pointer transition {{ $currentValue === (string) $optionValue ? 'border-[#11422d] bg-emerald-50/50' : 'border-slate-200 hover:border-slate-300 bg-slate-50/40' }}">
                                    <input type="radio" name="question_{{ $qId }}" value="{{ $optionValue }}"
                                        {{ $currentValue === (string) $optionValue ? 'checked' : '' }}
                                        onchange="handleAnswerChange({{ $qId }}, this.value, this)"
                                        class="w-4 h-4 text-[#11422d] focus:ring-emerald-600">
                                    <span class="text-sm font-medium text-slate-800">{{ $optLabel }}</span>
                                </label>
                            @endforeach
                        @else
                            <label for="studentAnswer_{{ $qId }}" class="text-xs font-bold text-slate-700 block uppercase tracking-wider">
                                Your answer
                            </label>
                            <input type="text" id="studentAnswer_{{ $qId }}" value="{{ $currentValue }}"
                                oninput="handleTextAnswerChange({{ $qId }}, this.value)"
                                placeholder="Type your exact answer..."
                                class="w-full bg-slate-50/60 text-slate-900 text-sm sm:text-base font-medium px-4 py-3 rounded-xl border-2 border-slate-300 focus:bg-white focus:border-[#11422d] focus:ring-2 focus:ring-emerald-100 focus:outline-none transition">
                            <p class="text-xs text-slate-500">
                                Identification: type your exact answer in the box above. Spelling counts.
                            </p>
                        @endif

                        <p class="question-req-error hidden text-xs font-semibold text-rose-600 pt-1">
                            Please answer this question before moving to the next question.
                        </p>
                    </div>
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl border border-slate-200/80 text-center">
                    <p class="text-sm font-bold text-slate-700">No questions loaded for this attempt.</p>
                </div>
            @endforelse

            <!-- Question Navigation Buttons -->
            <div class="flex items-center justify-between gap-4 pt-2">
                <span class="text-[11px] font-semibold text-slate-400">
                    No backtracking &bull; Use Skip to answer later
                </span>

                <div class="flex items-center gap-2.5">
                    <button type="button" id="skipQuestionBtn" onclick="skipCurrentQuestion()"
                        class="py-3 px-5 bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-800 text-xs sm:text-sm font-bold rounded-xl transition shadow-xs">
                        Skip
                    </button>
                    <button type="button" id="nextQuestionBtn" onclick="handleNextAction()"
                        class="py-3 px-6 bg-[#11422d] hover:bg-[#0d3423] text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs flex items-center gap-2">
                        <span id="nextBtnLabel">Next question</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Anti-Cheat Checks & Question Palette -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs uppercase font-bold text-slate-500 tracking-wider">Anti-Cheat Checks</p>
                    <span id="violationCounterBadge"
                        class="inline-flex items-center gap-1 text-[11px] font-bold {{ $violationCount > 0 ? 'text-rose-700 bg-rose-50' : 'text-emerald-700 bg-emerald-50' }} px-2 py-0.5 rounded-full">
                        <span
                            class="w-1.5 h-1.5 rounded-full {{ $violationCount > 0 ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                        <span id="violationCounterText">{{ $violationCount }}
                            {{ $violationCount === 1 ? 'Violation' : 'Violations' }}</span>
                    </span>
                </div>

                <div class="space-y-2.5 text-xs text-slate-600">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                        <span class="flex items-center gap-2"><span
                                class="text-emerald-600 font-bold">&check;</span><span>Tab switching</span></span>
                        <span class="text-emerald-700 font-semibold text-[11px]">Monitored</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                        <span class="flex items-center gap-2"><span
                                class="text-emerald-600 font-bold">&check;</span><span>Window switching</span></span>
                        <span class="text-emerald-700 font-semibold text-[11px]">Monitored</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50">
                        <span class="flex items-center gap-2"><span
                                class="text-emerald-600 font-bold">&check;</span><span>Full-screen exit</span></span>
                        <span class="text-emerald-700 font-semibold text-[11px]">Monitored</span>
                    </div>
                </div>
            </div>

            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">Question Progress</span>
                    <span id="answeredCountText" class="text-[11px] text-slate-400">0 / {{ $totalQuestions }}
                        Answered</span>
                </div>

                <div class="grid grid-cols-5 gap-2 text-center text-xs font-bold">
                    @foreach ($questionList as $index => $question)
                        <div data-palette-index="{{ $index }}" data-question-id="{{ $question->question_id }}"
                            class="palette-btn py-2 rounded-xl transition cursor-default select-none {{ $index === 0 ? 'bg-[#11422d] text-white ring-2 ring-emerald-600 shadow-xs' : 'bg-slate-100 text-slate-600' }}">
                            {{ $index + 1 }}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- ============================================================ -->
    <!-- MODAL: OFFLINE / CONNECTION LOST LOCK OVERLAY                -->
    <!-- ============================================================ -->
    <div id="offlineLockModal"
        class="fixed inset-0 bg-slate-900/90 backdrop-blur-md flex items-center justify-center z-[60] p-5 hidden">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 text-center shadow-2xl border border-rose-200 space-y-4">
            <div
                class="w-14 h-14 rounded-full bg-rose-50 text-rose-600 mx-auto flex items-center justify-center text-2xl font-black">
                &#9888;
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Connection Lost</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Your Wi-Fi or internet connection was interrupted. The exam screen is locked while offline, and your
                    timer continues running.
                </p>
            </div>
            <div
                class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-[11px] font-semibold text-amber-800">
                Reconnect your Wi-Fi to resume. If your exam closes while offline, you may appeal to your teacher for a
                retake.
            </div>
            <p class="text-[11px] text-slate-400 font-semibold animate-pulse">Waiting for connection...</p>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- MODAL: FULLSCREEN REQUIRED ENTRY (Satisfies Chrome Gesture)  -->
    <!-- ============================================================ -->
    <div id="enterFullscreenModal"
        class="fixed inset-0 bg-slate-900/80 backdrop-blur-md flex items-center justify-center z-50 p-5">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 text-center shadow-2xl border border-slate-100 space-y-4">
            <div
                class="w-14 h-14 rounded-full bg-emerald-50 text-[#11422d] mx-auto flex items-center justify-center text-2xl font-black">
                🖥️
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Full-Screen Mode Required</h3>
                <p class="text-xs text-slate-500 mt-1">QuizGuard requires full-screen mode to monitor academic
                    integrity.
                </p>
            </div>
            <p id="sidePanelError"
                class="hidden text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 p-3 rounded-xl">
            </p>
            <button type="button" onclick="grantFullscreenAndStart()"
                class="w-full py-3.5 bg-[#11422d] hover:bg-[#0d3423] text-white font-extrabold text-xs rounded-xl transition shadow-md">
                Enter Full-Screen &amp; Begin Exam
            </button>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- MODAL: VIOLATION DETECTED WARNING                            -->
    <!-- ============================================================ -->
    <div id="violationModal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-5 hidden">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 text-center shadow-2xl border border-slate-100 space-y-4">
            <div
                class="w-12 h-12 rounded-full bg-rose-50 text-rose-500 mx-auto flex items-center justify-center text-xl font-bold">
                ⚠️
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Violation detected</h3>
                <p class="text-xs text-slate-500 mt-1">You left the quiz window. This has been recorded.</p>
            </div>
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                <span id="violationReasonText">Tab switching</span>
            </div>
            <div class="space-y-1.5 pt-1">
                <div id="violationMeterSegments" class="flex items-center gap-2 justify-center">
                    @for ($v = 1; $v <= $maxViolations; $v++)
                        <div class="w-12 h-2 rounded-full {{ $v <= $violationCount ? 'bg-rose-500' : 'bg-slate-100' }}">
                        </div>
                    @endfor
                </div>
                <p id="violationMeterText" class="text-xs font-bold text-rose-600">Violation {{ $violationCount }} of
                    {{ $maxViolations }} allowed</p>
            </div>
            <button type="button" onclick="closeViolationModal()"
                class="w-full py-3 bg-[#11422d] hover:bg-[#0d3423] text-white font-bold text-xs rounded-xl transition shadow-xs">
                Return to Quiz
            </button>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- MODAL: SUBMIT CONFIRMATION                                   -->
    <!-- ============================================================ -->
    <div id="submitModal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-5 hidden">
        <div class="bg-white w-full max-w-sm rounded-3xl p-6 text-center shadow-2xl border border-slate-100 space-y-4">
            <div
                class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center text-xl font-bold">
                &check;
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Submit your quiz?</h3>
                <p id="modalSummaryText" class="text-xs text-slate-500 mt-1">You can't change your answers after
                    submitting.</p>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="closeSubmitModal()"
                    class="flex-1 py-3 bg-white border border-slate-200 text-slate-700 font-bold text-xs rounded-xl">
                    Review answers
                </button>
                <form id="submitQuizForm"
                    action="{{ $attemptId ? url('/student/attempts/' . $attemptId . '/submit') : $quizzesUrl }}"
                    method="{{ $attemptId ? 'POST' : 'GET' }}" class="flex-1">
                    @if ($attemptId)
                        @csrf
                    @endif
                    <button type="submit"
                        class="w-full py-3 bg-[#11422d] hover:bg-[#0d3423] text-white font-bold text-xs rounded-xl">
                        Submit quiz
                    </button>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Initialize exam state, timer, and question navigation
            const attemptId = @json($attemptId);
            const totalQuestions = {{ $totalQuestions }};
            const maxViolations = {{ $maxViolations }};
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const answersMap = @json($savedAnswers);
            const questionCards = Array.from(document.querySelectorAll('.question-card'));
            const questionIds = questionCards.map(c => c.dataset.questionId);

            let currentIndex = 0;
            let remainingSeconds = Math.max(0, Math.floor(Number({{ $remainingSec }})));
            let violations = {{ $violationCount }};
            let timerInterval = null;
            let lastViolationId = null;
            let saveTimer = null;
            let isSubmitting = false;
            let isMonitoringActive = false;
            let lastViolationSentAt = 0;
            let skippedQueue = [];
            let highestVisitedIndex = 0;
            let inRedemptionMode = false;

            const supportsFullscreenApi = Boolean(
                document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen
            );
            const isMobileDevice = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '') ||
                (navigator.maxTouchPoints > 1 && window.screen.width <= 1024);

            const MAX_SKIPS_PER_QUESTION = 2;
            const skipStorageKey = attemptId ? `quizguard_skips_${attemptId}` : null;
            let skipCounts = {};

            if (skipStorageKey) {
                try {
                    skipCounts = JSON.parse(sessionStorage.getItem(skipStorageKey) || '{}') || {};
                } catch (e) {
                    skipCounts = {};
                }
            }

            // Persist per-question skip counts in browser session storage
            function saveSkipCounts() {
                if (!skipStorageKey) return;
                try {
                    sessionStorage.setItem(skipStorageKey, JSON.stringify(skipCounts));
                } catch (e) {}
            }

            function getSkipsUsed(qId) {
                return Number(skipCounts[qId] || 0);
            }

            // Block leaving a question once its skip limit expires
            function isQuestionSkipLocked(qId) {
                return Boolean(qId) && !isQuestionAnswered(qId) && getSkipsUsed(qId) >= MAX_SKIPS_PER_QUESTION;
            }

            function isQuestionAnswered(qId) {
                if (!qId) return false;
                const textInput = document.getElementById(`studentAnswer_${qId}`);
                if (textInput && String(textInput.value).trim() !== '') {
                    answersMap[qId] = textInput.value;
                }
                const val = answersMap[qId];
                return val !== undefined && val !== null && String(val).trim() !== '';
            }

            function areAllQuestionsAnswered() {
                if (questionIds.length === 0) return true;
                return questionIds.every(qId => isQuestionAnswered(qId));
            }

            function removeFromSkippedQueue(index) {
                skippedQueue = skippedQueue.filter(i => i !== index);
            }

            // Move current unanswered question into skipped queue loop
            function skipCurrentQuestion() {
                const currentQId = questionIds[currentIndex];
                if (isQuestionAnswered(currentQId)) {
                    removeFromSkippedQueue(currentIndex);
                    advanceAfterSkipOrNext();
                    return;
                }
                if (getSkipsUsed(currentQId) >= MAX_SKIPS_PER_QUESTION) {
                    showQuestionError(true,
                        `Skip limit reached (${MAX_SKIPS_PER_QUESTION}/${MAX_SKIPS_PER_QUESTION}). Please answer this question to continue.`
                    );
                    updateNavigationButtons();
                    return;
                }

                const unansweredLeft = questionIds.filter(qId => !isQuestionAnswered(qId)).length;
                if (inRedemptionMode && unansweredLeft <= 1) {
                    showQuestionError(true, 'This is the last remaining question. Please answer it to submit.');
                    updateNavigationButtons();
                    return;
                }

                skipCounts[currentQId] = getSkipsUsed(currentQId) + 1;
                saveSkipCounts();

                skippedQueue = skippedQueue.filter(i => i !== currentIndex);
                skippedQueue.push(currentIndex);

                advanceAfterSkipOrNext();
            }

            // Advance forward or cycle through skipped questions queue
            function handleNextAction() {
                const currentQId = questionIds[currentIndex];
                const answeredNow = isQuestionAnswered(currentQId);

                if (!answeredNow) {
                    if (getSkipsUsed(currentQId) >= MAX_SKIPS_PER_QUESTION) {
                        showQuestionError(true,
                            `Skip limit reached (${MAX_SKIPS_PER_QUESTION}/${MAX_SKIPS_PER_QUESTION}). You must answer this question to continue.`
                        );
                    } else {
                        showQuestionError(true, 'Please answer this question or click Skip.');
                    }
                    return;
                }

                removeFromSkippedQueue(currentIndex);

                if (areAllQuestionsAnswered()) {
                    openSubmitModal();
                    return;
                }

                advanceAfterSkipOrNext();
            }

            // Advance forward or wrap sequentially through remaining unanswered items.
            function advanceAfterSkipOrNext() {
                if (!inRedemptionMode && currentIndex < totalQuestions - 1) {
                    showQuestion(currentIndex + 1, true);
                    return;
                }

                inRedemptionMode = true;
                skippedQueue = skippedQueue.filter(idx => !isQuestionAnswered(questionIds[idx]));

                questionIds.forEach((qId, idx) => {
                    if (!isQuestionAnswered(qId) && !skippedQueue.includes(idx)) {
                        skippedQueue.push(idx);
                    }
                });

                // Find next unanswered question forward from currentIndex, wrapping around.
                let nextUnansweredIdx = -1;
                for (let offset = 1; offset <= totalQuestions; offset++) {
                    const candidateIdx = (currentIndex + offset) % totalQuestions;
                    if (!isQuestionAnswered(questionIds[candidateIdx])) {
                        nextUnansweredIdx = candidateIdx;
                        break;
                    }
                }

                if (nextUnansweredIdx !== -1) {
                    if (nextUnansweredIdx === currentIndex) {
                        refreshPaletteUI();
                    } else {
                        showQuestion(nextUnansweredIdx, true);
                    }
                } else if (areAllQuestionsAnswered()) {
                    openSubmitModal();
                }
            }

            // Sync skip button, navigation buttons, and lock banners.
            function updateNavigationButtons() {
                const currentQId = questionIds[currentIndex];
                const currentAnswered = isQuestionAnswered(currentQId);
                const allAnswered = areAllQuestionsAnswered();
                const skipsUsed = getSkipsUsed(currentQId);
                const remainingSkips = Math.max(0, MAX_SKIPS_PER_QUESTION - skipsUsed);
                const unansweredLeft = questionIds.filter(qId => !isQuestionAnswered(qId)).length;
                const skipLocked = isQuestionSkipLocked(currentQId);

                const skipBtn = document.getElementById('skipQuestionBtn');
                const nextBtn = document.getElementById('nextQuestionBtn');
                const nextLabel = document.getElementById('nextBtnLabel');
                const banner = document.getElementById('redemptionBanner');
                const lockBanner = document.getElementById('skipLockBanner');
                const badge = document.getElementById('skippedRemainingBadge');

                lockBanner?.classList.toggle('hidden', !skipLocked);

                if (allAnswered) {
                    skipBtn?.classList.add('hidden');
                    if (nextLabel) nextLabel.textContent = 'Finish & Submit';
                    if (nextBtn) {
                        nextBtn.className =
                            'py-3 px-6 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs flex items-center gap-2';
                    }
                    banner?.classList.add('hidden');
                } else {
                    if (skipBtn) {
                        if (currentAnswered) {
                            skipBtn.classList.add('hidden');
                        } else if (inRedemptionMode && unansweredLeft <= 1) {
                            skipBtn.classList.remove('hidden');
                            skipBtn.disabled = true;
                            skipBtn.className =
                                'py-3 px-5 bg-slate-100 border border-slate-200 text-slate-400 text-xs sm:text-sm font-bold rounded-xl cursor-not-allowed';
                            skipBtn.textContent = 'Last Question';
                        } else if (remainingSkips <= 0) {
                            skipBtn.classList.remove('hidden');
                            skipBtn.disabled = true;
                            skipBtn.className =
                                'py-3 px-5 bg-rose-50 border border-rose-200 text-rose-400 text-xs sm:text-sm font-bold rounded-xl cursor-not-allowed';
                            skipBtn.textContent = 'Skip (0 left)';
                        } else {
                            skipBtn.classList.remove('hidden');
                            skipBtn.disabled = false;
                            skipBtn.className =
                                'py-3 px-5 bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-800 text-xs sm:text-sm font-bold rounded-xl transition shadow-xs cursor-pointer';
                            skipBtn.textContent = `Skip (${remainingSkips} left)`;
                        }
                    }

                    if (nextBtn) {
                        nextBtn.className =
                            'py-3 px-6 bg-[#11422d] hover:bg-[#0d3423] text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs flex items-center gap-2';
                    }

                    if (inRedemptionMode) {
                        banner?.classList.toggle('hidden', skipLocked);
                        if (badge) badge.textContent = `${unansweredLeft} left`;
                        if (nextLabel) nextLabel.textContent = 'Next Skipped';
                    } else {
                        banner?.classList.add('hidden');
                        if (nextLabel) nextLabel.textContent = 'Next question';
                    }
                }
            }

            // Hide exam workspace whenever required fullscreen is missing.
            function setWorkspaceVisible(visible) {
                const ws = document.getElementById('examWorkspace');
                if (!ws) return;
                ws.classList.toggle('opacity-0', !visible);
                ws.classList.toggle('pointer-events-none', !visible);
            }

            // Detect side panels, split-screen, or desktop/mobile multi-window.
            function isFullScreenOccupied() {
                const activeTag = document.activeElement?.tagName;
                const isTypingInput = activeTag === 'INPUT' || activeTag === 'TEXTAREA';
                const widthRatio = window.innerWidth / Math.max(1, window.screen.width);
                const heightRatio = window.innerHeight / Math.max(1, window.screen.height);

                if (widthRatio < 0.90) return false;
                if (!isTypingInput && heightRatio < 0.62) return false;

                if (supportsFullscreenApi && !isMobileDevice) {
                    const fsActive = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                    if (!fsActive || Math.abs(window.innerHeight - window.screen.height) > 50) {
                        return false;
                    }
                }
                return true;
            }

            // Trigger full screen when supported and activate proctor monitoring.
            function grantFullscreenAndStart() {
                const errBox = document.getElementById('sidePanelError');
                const requestFs = document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen;

                if (supportsFullscreenApi && requestFs) {
                    Promise.resolve(requestFs.call(document.documentElement)).then(() => {
                        setTimeout(() => {
                            if (!isFullScreenOccupied()) {
                                document.exitFullscreen?.().catch(() => {});
                                if (errBox) {
                                    errBox.textContent =
                                        'Split-screen, side panel, or floating window detected. Close all overlays before starting.';
                                    errBox.classList.remove('hidden');
                                }
                                return;
                            }
                            if (errBox) errBox.classList.add('hidden');
                            document.getElementById('enterFullscreenModal').classList.add('hidden');
                            setWorkspaceVisible(true);
                            isMonitoringActive = true;
                        }, 300);
                    }).catch(() => {
                        if (errBox) {
                            errBox.textContent =
                                'Unable to enter full-screen mode. Close external overlays and try again.';
                            errBox.classList.remove('hidden');
                        }
                    });
                } else {
                    if (!isFullScreenOccupied()) {
                        if (errBox) {
                            errBox.textContent =
                                'Split-screen or floating window detected. Use full browser height and width to begin.';
                            errBox.classList.remove('hidden');
                        }
                        return;
                    }
                    if (errBox) errBox.classList.add('hidden');
                    document.getElementById('enterFullscreenModal').classList.add('hidden');
                    setWorkspaceVisible(true);
                    isMonitoringActive = true;
                }
            }

            function showQuestionError(show, message = 'Please answer this question before moving to the next question.') {
                const activeCard = document.querySelector(`.question-card[data-index="${currentIndex}"]`);
                const errEl = activeCard?.querySelector('.question-req-error');
                if (!errEl) return;
                errEl.textContent = message;
                errEl.classList.toggle('hidden', !show);
            }

            // Switch visible question card and update progress indicators
            function showQuestion(index, bypassSkipLock = false) {
                if (totalQuestions === 0 || index < 0 || index >= totalQuestions) return;
                if (!bypassSkipLock && index !== currentIndex && isQuestionSkipLocked(questionIds[currentIndex])) {
                    showQuestionError(true,
                        `Skip limit reached (${MAX_SKIPS_PER_QUESTION}/${MAX_SKIPS_PER_QUESTION}). You must answer this question before moving on.`
                    );
                    return;
                }

                showQuestionError(false);
                currentIndex = index;

                if (index > highestVisitedIndex) highestVisitedIndex = index;

                document.querySelectorAll('.question-card').forEach(card => {
                    card.classList.toggle('hidden', Number(card.dataset.index) !== index);
                });

                const progressLabel = `Question ${index + 1} of ${totalQuestions}`;
                document.getElementById('desktopProgressText').textContent = progressLabel;
                document.getElementById('mobileProgressText').textContent = progressLabel;

                refreshPaletteUI();
            }

            let lastSeenAnnouncementId = null;

            function dismissTeacherAnnouncement() {
                document.getElementById('teacherAnnouncementBanner')?.classList.add('hidden');
            }

            let isOfflineLocked = false;
            let offlineFailedPings = 0;

            // Lock exam interface immediately when internet connection drops.
            function lockExamOffline() {
                if (isSubmitting || isOfflineLocked) return;
                isOfflineLocked = true;
                document.getElementById('offlineLockModal')?.classList.remove('hidden');
            }

            // Unlock exam interface and log connection interruption on reconnect.
            function handleConnectionRestored() {
                if (!isOfflineLocked) return;
                isOfflineLocked = false;
                offlineFailedPings = 0;
                document.getElementById('offlineLockModal')?.classList.add('hidden');
                pollExamLiveStatus();
            }

            window.addEventListener('offline', lockExamOffline);
            window.addEventListener('online', handleConnectionRestored);
            if (!navigator.onLine) {
                lockExamOffline();
            }

            // Poll teacher announcements and early quiz termination status.
            function pollExamLiveStatus() {
                if (!attemptId || isSubmitting) return;
                if (!navigator.onLine) {
                    lockExamOffline();
                    return;
                }

                fetch(`/student/attempts/${attemptId}/live-status`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => {
                        if (!res.ok) throw new Error('Network check failed');
                        return res.json();
                    })
                    .then(data => {
                        offlineFailedPings = 0;
                        if (isOfflineLocked) {
                            handleConnectionRestored();
                        }

                        if (data?.ended) {
                            isSubmitting = true;
                            isMonitoringActive = false;
                            clearInterval(timerInterval);
                            window.location.href = data.redirect_url || `/student/attempts/${attemptId}/result`;
                            return;
                        }

                        if (typeof data?.remaining_sec === 'number') {
                            remainingSeconds = Math.min(remainingSeconds, Math.max(0, data.remaining_sec));
                        }

                        const ann = data?.announcement;
                        if (ann && ann.id && ann.id !== lastSeenAnnouncementId) {
                            lastSeenAnnouncementId = ann.id;
                            const textEl = document.getElementById('teacherAnnouncementText');
                            const timeEl = document.getElementById('teacherAnnouncementTime');
                            const banner = document.getElementById('teacherAnnouncementBanner');
                            if (textEl) textEl.textContent = ann.message;
                            if (timeEl) timeEl.textContent = ann.sent_at ? `Sent at ${ann.sent_at}` : '';
                            banner?.classList.remove('hidden');
                        }
                    })
                    .catch(() => {
                        offlineFailedPings++;
                        if (!navigator.onLine || offlineFailedPings >= 2) {
                            lockExamOffline();
                        }
                    });
            }

            setInterval(pollExamLiveStatus, 4000);
            pollExamLiveStatus();

            // Update read-only question status indicators in sidebar
            function refreshPaletteUI() {
                let answeredCount = 0;

                document.querySelectorAll('.palette-btn').forEach(badge => {
                    const idx = Number(badge.dataset.paletteIndex);
                    const qId = badge.dataset.questionId;
                    const answered = isQuestionAnswered(qId);
                    const isSkipped = !answered && skippedQueue.includes(idx);

                    if (answered) answeredCount++;

                    badge.className = 'palette-btn py-2 rounded-xl transition cursor-default select-none ';

                    if (idx === currentIndex) {
                        badge.className += 'bg-[#11422d] text-white ring-2 ring-emerald-600 shadow-xs';
                    } else if (answered) {
                        badge.className += 'bg-emerald-100/70 text-[#11422d]';
                    } else if (isSkipped) {
                        badge.className += 'bg-amber-100 text-amber-800 border border-amber-300';
                    } else {
                        badge.className += 'bg-slate-100 text-slate-600';
                    }
                });

                const answeredEl = document.getElementById('answeredCountText');
                const summaryEl = document.getElementById('modalSummaryText');
                if (answeredEl) answeredEl.textContent = `${answeredCount} / ${totalQuestions} Answered`;
                if (summaryEl) {
                    summaryEl.textContent =
                        `You answered ${answeredCount} of ${totalQuestions} questions. You can't change your answers after submitting.`;
                }
                updateNavigationButtons();
            }

            function persistAnswer(questionId, value) {
                answersMap[questionId] = value;
                if (String(value).trim() !== '') {
                    const idx = questionIds.indexOf(String(questionId));
                    if (idx !== -1) removeFromSkippedQueue(idx);
                    showQuestionError(false);
                }
                refreshPaletteUI();

                if (!attemptId) return;
                const statusEl = document.getElementById('saveStatusText');
                if (statusEl) statusEl.textContent = 'Saving answer...';

                fetch(`/student/attempts/${attemptId}/answer`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            question_id: questionId,
                            student_answer: value
                        }),
                    })
                    .then(() => {
                        if (statusEl) statusEl.textContent = 'Answer saved';
                    })
                    .catch(() => {
                        if (statusEl) statusEl.textContent = 'Save failed';
                    });
            }

            function handleAnswerChange(questionId, value) {
                persistAnswer(questionId, value);
            }

            function handleTextAnswerChange(questionId, value) {
                answersMap[questionId] = value;
                if (String(value).trim() !== '') {
                    const idx = questionIds.indexOf(String(questionId));
                    if (idx !== -1) removeFromSkippedQueue(idx);
                    showQuestionError(false);
                }
                refreshPaletteUI();
                clearTimeout(saveTimer);
                saveTimer = setTimeout(() => persistAnswer(questionId, value), 500);
            }

            // Format clean countdown timer without overlap or decimals
            function startExamTimer() {
                if (timerInterval) clearInterval(timerInterval);

                const updateDisplay = () => {
                    const pureSeconds = Math.max(0, Math.floor(remainingSeconds));
                    const mins = String(Math.floor(pureSeconds / 60)).padStart(2, '0');
                    const secs = String(pureSeconds % 60).padStart(2, '0');
                    const formatted = `${mins}:${secs} left`;

                    document.getElementById('desktopTimerText').textContent = formatted;
                    document.getElementById('mobileTimerText').textContent = formatted;
                };

                updateDisplay();
                timerInterval = setInterval(() => {
                    if (remainingSeconds <= 0) {
                        clearInterval(timerInterval);
                        if (!isSubmitting) {
                            isSubmitting = true;
                            document.getElementById('submitQuizForm').submit();
                        }
                        return;
                    }
                    remainingSeconds = Math.max(0, remainingSeconds - 1);
                    updateDisplay();
                }, 1000);
            }

            // Deduplicate rapid simultaneous violation triggers within 1.5 seconds
            function recordViolation(violationType) {
                if (isSubmitting || !isMonitoringActive || isOfflineLocked || !navigator.onLine) return;
                const nowMs = Date.now();
                if (nowMs - lastViolationSentAt < 1500) return;
                lastViolationSentAt = nowMs;

                const activeCard = document.querySelector(`.question-card[data-index="${currentIndex}"]`);
                const activeQuestionId = activeCard ? activeCard.dataset.questionId : null;

                if (attemptId) {
                    fetch(`/student/attempts/${attemptId}/violation`, {
                            method: 'POST',
                            keepalive: true,
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                violation_type: violationType,
                                question_id: activeQuestionId
                            }),
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data?.deduplicated) return;
                            if (data?.violation_id) lastViolationId = data.violation_id;
                            if (data?.violation_count !== undefined) violations = data.violation_count;
                            if (data?.auto_submitted) {
                                isSubmitting = true;
                                isMonitoringActive = false;
                                window.location.href = `/student/attempts/${attemptId}/result`;
                                return;
                            }

                            openViolationModal(violationType);
                        })
                        .catch(() => {});
                }
            }

            // Auto submit only after exceeding allowed violation limit
            function openViolationModal(reason = 'Tab switching') {
                document.getElementById('violationReasonText').textContent = reason;
                document.getElementById('violationCounterText').textContent =
                    `${violations} ${violations === 1 ? 'Violation' : 'Violations'}`;
                document.getElementById('violationMeterText').textContent =
                    `Violation ${violations} of ${maxViolations} allowed`;

                const segments = document.getElementById('violationMeterSegments')?.children || [];
                Array.from(segments).forEach((seg, idx) => {
                    seg.className = `w-12 h-2 rounded-full ${idx < violations ? 'bg-rose-500' : 'bg-slate-100'}`;
                });

                document.getElementById('violationModal').classList.remove('hidden');

                if (violations > maxViolations && !isSubmitting) {
                    isSubmitting = true;
                    setTimeout(() => document.getElementById('submitQuizForm').submit(), 1200);
                }
            }

            function closeViolationModal() {
                if (attemptId && lastViolationId) {
                    fetch(`/student/attempts/${attemptId}/violation/${lastViolationId}/return`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                    }).catch(() => {});
                    lastViolationId = null;
                }
                document.getElementById('violationModal').classList.add('hidden');
                if (supportsFullscreenApi && !document.fullscreenElement && document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen()
                        .then(() => {
                            setTimeout(() => {
                                if (!document.fullscreenElement && !isSubmitting) {
                                    isMonitoringActive = false;
                                    setWorkspaceVisible(false);
                                    document.getElementById('enterFullscreenModal')?.classList.remove('hidden');
                                }else {
                                    setWorkspaceVisible(true);
                                }
                            }, 250);
                        })
                        .catch(() => {
                            if (!isSubmitting) {
                                isMonitoringActive = false;
                                setWorkspaceVisible(false);
                                document.getElementById('enterFullscreenModal')?.classList.remove('hidden');
                            }
                        });
                }
                else {
                    setWorkspaceVisible(true);
                }
            }

            // Flush pending identification answer before opening submit modal
            function openSubmitModal() {
                const activeCard = document.querySelector(`.question-card[data-index="${currentIndex}"]`);
                const activeQId = activeCard?.dataset.questionId;
                const textInput = activeQId ? document.getElementById(`studentAnswer_${activeQId}`) : null;
                if (textInput) {
                    clearTimeout(saveTimer);
                    persistAnswer(activeQId, textInput.value);
                }

                // Jump to first unanswered question and block incomplete submission
                const cards = Array.from(document.querySelectorAll('.question-card'));
                const firstUnanswered = cards.find(card => !isQuestionAnswered(card.dataset.questionId));

                if (firstUnanswered) {
                    const targetIdx = Number(firstUnanswered.dataset.index);
                    showQuestion(targetIdx);
                    showQuestionError(true, 'Please answer all questions before submitting your quiz.');
                    return;
                }

                refreshPaletteUI();
                document.getElementById('submitModal').classList.remove('hidden');
            }

            function closeSubmitModal() {
                document.getElementById('submitModal').classList.add('hidden');
            }

            // Briefly black out exam screen on screenshot key detection.
            function triggerScreenshotBlanking() {
                document.body.classList.add('opacity-0');
                try {
                    navigator.clipboard?.writeText('').catch(() => {});
                } catch (e) {}
                setTimeout(() => {
                    document.body.classList.remove('opacity-0');
                }, 2200);
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    recordViolation(isMobileDevice ? 'App minimized / Switched' : 'Tab switching');
                }
            });

            window.addEventListener('pagehide', () => {
                if (isMonitoringActive && !isSubmitting) {
                    recordViolation(isMobileDevice ? 'App minimized / Switched' : 'Window switching');
                }
            });

            document.addEventListener('freeze', () => {
                if (isMonitoringActive && !isSubmitting) {
                    recordViolation('App minimized / Switched');
                }
            });

            window.addEventListener('blur', () => {
                if (!document.hidden) {
                    recordViolation(isMobileDevice ? 'Floating app / Focus lost' : 'Window switching');
                }
            });

            function handleFullscreenExitCheck() {
                if (supportsFullscreenApi && !document.fullscreenElement && !document.webkitFullscreenElement) {
                    setWorkspaceVisible(false);
                    recordViolation('Full-screen exit');
                }
            }

            document.addEventListener('fullscreenchange', handleFullscreenExitCheck);
            document.addEventListener('webkitfullscreenchange', handleFullscreenExitCheck);

            // Detect desktop side panels and mobile split-screen windows.
            window.addEventListener('resize', () => {
                if (!isMonitoringActive) return;
                const inFs = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                const occupied = isFullScreenOccupied();
                setWorkspaceVisible(occupied);
                if ((!supportsFullscreenApi || inFs) && !isFullScreenOccupied()) {
                    recordViolation(isMobileDevice ? 'Mobile split-screen' : 'Side panel / Split-screen');
                }
            });

            // Block copy, cut, and drag attempts on exam content.
            ['copy', 'cut', 'dragstart'].forEach(evtName => {
                document.addEventListener(evtName, (e) => {
                    const tag = e.target?.tagName;
                    if (tag === 'INPUT' || tag === 'TEXTAREA') return;
                    e.preventDefault();
                    recordViolation('Copy / Drag attempt');
                });
            });

            // Intercept desktop and mobile browser screenshot shortcuts.
            document.addEventListener('keyup', (e) => {
                if (e.key === 'PrintScreen' || e.keyCode === 44) {
                    triggerScreenshotBlanking();
                    recordViolation('Screenshot / Print attempt');
                }
            });

            document.addEventListener('keydown', (e) => {
                const key = (e.key || '').toUpperCase();
                if ((e.metaKey && e.shiftKey && ['S', '3', '4', '5'].includes(key)) ||
                    ((e.ctrlKey || e.metaKey) && key === 'P')) {
                    e.preventDefault();
                    triggerScreenshotBlanking();
                    recordViolation('Screenshot / Print attempt');
                }
            });

            document.getElementById('submitQuizForm')?.addEventListener('submit', () => {
                isSubmitting = true;
                if (skipStorageKey) {
                    try {
                        sessionStorage.removeItem(skipStorageKey);
                    } catch (e) {}
                }
            });

            refreshPaletteUI();
            showQuestion(0);
            startExamTimer();

            // Enforce fullscreen and active window focus continuously during exam.
            setInterval(() => {
                if (!isMonitoringActive || isSubmitting || isOfflineLocked) return;

                const enterModalOpen = !document.getElementById('enterFullscreenModal')?.classList.contains('hidden');
                const violationModalOpen = !document.getElementById('violationModal')?.classList.contains('hidden');
                if (enterModalOpen || violationModalOpen) return;

                const inFullscreen = !supportsFullscreenApi ||
                    Boolean(document.fullscreenElement || document.webkitFullscreenElement);

                if (!inFullscreen) {
                    setWorkspaceVisible(false);
                    recordViolation('Full-screen exit');
                    return;
                }

                if (!document.hasFocus() || document.hidden) {
                    recordViolation(isMobileDevice ? 'Floating app / Focus lost' : 'Window switching');
                }
            }, 1000);
        </script>
    @endpush
@endsection
