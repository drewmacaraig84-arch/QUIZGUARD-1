@extends('shared_layouts.teacher')

@section('title', 'Live Monitoring - ' . ($quiz->title ?? 'Quiz'))

@section('content')
    @php
        $subjectName = $quiz->subject->subject_name ?? ($quiz->subject->subject_code ?? 'Subject');
        $sectionName = $quiz->section->section_name ?? 'All Sections';
        $startedLabel = $quiz->open_at ? \Carbon\Carbon::parse($quiz->open_at)->format('g:i A') : 'N/A';
        $closesLabel = $quiz->closed_at ? \Carbon\Carbon::parse($quiz->closed_at)->format('g:i A') : 'N/A';
    @endphp

    <div class="space-y-6">
        <!-- Search Bar + Live Sync Indicator -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" id="liveStudentSearch" oninput="renderLiveStudents()" placeholder="Search student ID..."
                    class="w-full bg-white text-xs text-slate-700 pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:border-[#11422d] focus:outline-none transition shadow-xs">
            </div>

            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-400">
                <span id="syncPulseDot" class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span id="liveSyncLabel">Live Sync Active &bull; Updated {{ $initialData['updated_at'] }}</span>
            </span>
        </div>

        <!-- Breadcrumb, Title & Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-1.5 text-xs font-medium text-slate-400">
                    <a href="{{ url('/teacher/quizzes') }}" class="hover:text-slate-700 transition">Quizzes</a>
                    <span>/</span>
                    <span class="text-slate-600">{{ $quiz->title }}</span>
                    <span>/</span>
                    <span class="text-slate-800 font-semibold">Live</span>
                </div>

                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Live Monitoring</h1>
                    <span id="liveStateBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $initialData['is_live'] ? 'bg-rose-50 text-rose-600 border border-rose-200/80' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                        <span id="liveStateDot" class="w-1.5 h-1.5 rounded-full {{ $initialData['is_live'] ? 'bg-rose-500 animate-pulse' : 'bg-slate-400' }}"></span>
                        <span id="liveStateText">{{ $initialData['is_live'] ? 'LIVE' : 'ENDED' }}</span>
                    </span>
                </div>

                <p class="text-xs text-slate-500 mt-1">
                    {{ $subjectName }} &bull; {{ $sectionName }} &bull; Code: <strong>{{ $quiz->quiz_code }}</strong>
                    &bull; Started {{ $startedLabel }} &bull; Closes {{ $closesLabel }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs font-bold text-[#11422d]">
                    <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span id="liveCountdownLabel">--:-- left</span>
                </div>

                <button type="button" id="announcementBtn" onclick="openAnnouncementModal()"
                    {{ !$initialData['is_live'] ? 'disabled' : '' }}
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 disabled:opacity-50 text-slate-700 text-xs font-bold transition shadow-xs cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span>Send Announcement</span>
                </button>

                <button type="button" id="endQuizBtn" onclick="openEndQuizModal()"
                    {{ !$initialData['is_live'] ? 'disabled' : '' }}
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 disabled:opacity-50 border border-rose-200 text-rose-600 text-xs font-bold transition shadow-xs cursor-pointer">
                    End Quiz
                </button>
            </div>
        </div>

        <!-- Dynamic Feedback Banner -->
        <div id="liveActionToast" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 flex items-center justify-between">
            <span id="liveActionToastText"></span>
            <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-emerald-700 hover:text-emerald-900 font-bold cursor-pointer">&times;</button>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#11422d] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <p id="kpiTakingNow" class="text-2xl font-black text-slate-900 leading-none">
                        {{ $initialData['kpis']['taking_now'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-700 mt-1">Taking now</p>
                    <p id="kpiTotalStudents" class="text-[11px] text-slate-400">
                        of {{ $initialData['kpis']['total_students'] }} students
                    </p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <p id="kpiSubmitted" class="text-2xl font-black text-slate-900 leading-none">
                        {{ $initialData['kpis']['submitted'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-700 mt-1">Submitted</p>
                    <p class="text-[11px] font-semibold text-emerald-600">Completed attempts</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p id="kpiNotStarted" class="text-2xl font-black text-slate-900 leading-none">
                        {{ $initialData['kpis']['not_started'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-700 mt-1">Not started</p>
                    <p class="text-[11px] text-slate-400">Haven't opened the quiz</p>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <p id="kpiViolations" class="text-2xl font-black text-slate-900 leading-none">
                        {{ $initialData['kpis']['total_violations'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-700 mt-1">Violations</p>
                    <p id="kpiFlaggedStudents" class="text-[11px] font-semibold text-rose-600">
                        {{ $initialData['kpis']['flagged_students'] }} students flagged
                    </p>
                </div>
            </div>
        </div>

        <!-- Main Grid: Live Students (Left) + Leaderboard & Violation Feed (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Live Students Table -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Live Students (By Student ID)</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Updates automatically every 3 seconds as students answer</p>
                    </div>

                    <div class="inline-flex p-1 bg-slate-100 rounded-xl text-xs font-semibold">
                        <button type="button" onclick="setLiveTab('all', this)" class="live-tab-btn px-3 py-1.5 rounded-lg bg-[#11422d] text-white transition cursor-pointer">
                            All <span id="tabAllCount">{{ $initialData['kpis']['total_students'] }}</span>
                        </button>
                        <button type="button" onclick="setLiveTab('flagged', this)" class="live-tab-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            Flagged <span id="tabFlaggedCount">{{ $initialData['kpis']['flagged_students'] }}</span>
                        </button>
                        <button type="button" onclick="setLiveTab('top', this)" class="live-tab-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">
                            Top Performers
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Student ID</th>
                                <th class="px-4 py-3">Progress</th>
                                <th class="px-4 py-3">Correct</th>
                                <th class="px-4 py-3">Violations</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody id="liveStudentsTbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>

            <!-- Right Column: Leaderboard + Violation Feed -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Live Leaderboard -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Live Leaderboard</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Top scores right now</p>
                        </div>
                        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm" title="Top Performers">&#127942;</span>
                    </div>

                    <div id="liveLeaderboardList" class="divide-y divide-slate-100"></div>
                </div>

                <!-- Live Violation Feed -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Live Violation Feed</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Newest first</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                            Live
                        </span>
                    </div>

                    <div id="liveViolationFeedList" class="divide-y divide-slate-100 max-h-80 overflow-y-auto"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Announcement Modal -->
    <div id="announcementModal"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 hidden">
        <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Send Announcement</h3>
                <button type="button" onclick="closeAnnouncementModal()" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>
            <p class="text-xs text-slate-500">Broadcast a message to all students currently taking
                <strong>{{ $quiz->title }}</strong>.
            </p>
            <textarea id="announcementInput" rows="3" maxlength="500" placeholder="e.g. You have 5 minutes remaining. Please review your answers."
                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700 focus:border-[#11422d] focus:outline-none"></textarea>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeAnnouncementModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="sendAnnouncementSubmitBtn" onclick="submitLiveAnnouncement()" class="px-4 py-2 rounded-xl bg-[#11422d] hover:bg-[#0d3423] text-white text-xs font-bold cursor-pointer">
                    Send to Students
                </button>
            </div>
        </div>
    </div>

    <!-- End Quiz Confirmation Modal -->
    <div id="endQuizModal"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 hidden">
        <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">End Quiz Early?</h3>
                <button type="button" onclick="closeEndQuizModal()" class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
                This will close <strong>{{ $quiz->title }}</strong> immediately and auto-submit all active student attempts. This action cannot be undone.
            </p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeEndQuizModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="confirmEndQuizBtn" onclick="confirmEndQuizEarly()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                    Yes, End Quiz
                </button>
            </div>
        </div>
    </div>

    <script>
        const quizId = {{ (int) $quiz->quiz_id }};
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let livePayload = @json($initialData);
        let totalQuestions = Number(livePayload.total_questions || 1);
        let maxViolations = Number(livePayload.max_violation || 3);
        let remainingSeconds = Number(livePayload.seconds_left || 0);
        let activeTab = 'all';
        let isPolling = false;

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        function avatarToneForStatus(status) {
            if (status === 'flagged') return 'bg-amber-50 text-amber-700';
            if (status === 'auto_submitted') return 'bg-rose-50 text-rose-700';
            if (status === 'not_started') return 'bg-slate-100 text-slate-600';
            return 'bg-emerald-50 text-[#11422d]';
        }

        function statusBadgeHtml(status) {
            if (status === 'active') {
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Active</span>';
            }
            if (status === 'flagged') {
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Flagged</span>';
            }
            if (status === 'auto_submitted') {
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200/70 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Auto-submitted</span>';
            }
            if (status === 'submitted') {
                return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50/70 text-[#11422d] border border-emerald-200/70">Submitted</span>';
            }
            return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Not started</span>';
        }

        function violationPillHtml(count, status) {
            if (status === 'auto_submitted' || count > maxViolations) {
                return `<span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-600 border border-rose-200/70">${count} / ${maxViolations}</span>`;
            }
            if (count > 0) {
                return `<span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/70">${count} / ${maxViolations}</span>`;
            }
            return `<span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">0 / ${maxViolations}</span>`;
        }

        function progressBarColor(status) {
            if (status === 'flagged') return 'bg-amber-400';
            if (status === 'auto_submitted') return 'bg-rose-500';
            if (status === 'not_started') return 'bg-slate-300';
            return 'bg-[#11422d]';
        }

        function setLiveTab(tab, btn) {
            activeTab = tab;
            document.querySelectorAll('.live-tab-btn').forEach(b => {
                b.className =
                    'live-tab-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer';
            });
            btn.className = 'live-tab-btn px-3 py-1.5 rounded-lg bg-[#11422d] text-white transition cursor-pointer';
            renderLiveStudents();
        }

        function renderKpisAndHeader() {
            const kpis = livePayload.kpis || {};
            document.getElementById('kpiTakingNow').textContent = kpis.taking_now ?? 0;
            document.getElementById('kpiTotalStudents').textContent = `of ${kpis.total_students ?? 0} students`;
            document.getElementById('kpiSubmitted').textContent = kpis.submitted ?? 0;
            document.getElementById('kpiNotStarted').textContent = kpis.not_started ?? 0;
            document.getElementById('kpiViolations').textContent = kpis.total_violations ?? 0;
            document.getElementById('kpiFlaggedStudents').textContent = `${kpis.flagged_students ?? 0} students flagged`;
            document.getElementById('tabAllCount').textContent = kpis.total_students ?? 0;
            document.getElementById('tabFlaggedCount').textContent = kpis.flagged_students ?? 0;

            const syncEl = document.getElementById('liveSyncLabel');
            if (syncEl) {
                syncEl.textContent =
                    `${livePayload.is_live ? 'Live Sync Active' : 'Quiz Closed'} • Updated ${livePayload.updated_at || ''}`;
            }

            const badge = document.getElementById('liveStateBadge');
            const dot = document.getElementById('liveStateDot');
            const text = document.getElementById('liveStateText');
            if (livePayload.is_live) {
                badge.className =
                    'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-rose-50 text-rose-600 border border-rose-200/80';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse';
                text.textContent = 'LIVE';
            } else {
                badge.className =
                    'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-slate-400';
                text.textContent = 'ENDED';
                document.getElementById('announcementBtn')?.setAttribute('disabled', 'disabled');
                document.getElementById('endQuizBtn')?.setAttribute('disabled', 'disabled');
            }
        }

        function renderLiveStudents() {
            const query = (document.getElementById('liveStudentSearch')?.value || '').toLowerCase().trim();
            let list = [...(livePayload.students || [])];

            if (activeTab === 'flagged') {
                list = list.filter(s => s.violations > 0);
            } else if (activeTab === 'top') {
                list = list.filter(s => s.correct !== null).sort((a, b) => b.correct - a.correct || b.answered - a
                .answered);
            }

            if (query) {
                list = list.filter(s => String(s.student_id_num).toLowerCase().includes(query));
            }

            const tbody = document.getElementById('liveStudentsTbody');
            if (!list.length) {
                tbody.innerHTML =
                    '<tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No students match this filter.</td></tr>';
                return;
            }

            tbody.innerHTML = list.map(s => {
                const pct = totalQuestions > 0 ? Math.min(100, Math.round((s.answered / totalQuestions) * 100)) : 0;
                const correctLabel = s.correct !== null ? `${s.correct}/${Math.max(s.answered, s.correct)}` : '-';
                const avatarTone = avatarToneForStatus(s.status);
                return `
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full ${avatarTone} font-bold text-[11px] flex items-center justify-center shrink-0">
                                    #${escapeHtml(s.avatar_code)}
                                </div>
                                <span class="font-bold text-slate-900 whitespace-nowrap">ID: ${escapeHtml(s.student_id_num)}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 min-w-[130px]">
                            <div class="text-[11px] font-semibold text-slate-600 mb-1">Q ${s.answered} / ${totalQuestions}</div>
                            <div class="w-28 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full ${progressBarColor(s.status)} rounded-full transition-all" style="width: ${pct}%"></div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-bold text-slate-800">${correctLabel}</td>
                        <td class="px-4 py-3.5 whitespace-nowrap">${violationPillHtml(s.violations, s.status)}</td>
                        <td class="px-5 py-3.5">${statusBadgeHtml(s.status)}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderLeaderboardAndFeed() {
            const top = [...(livePayload.students || [])]
                .filter(s => s.correct !== null)
                .sort((a, b) => b.correct - a.correct || b.answered - a.answered)
                .slice(0, 5);

            const rankColors = [
                'bg-amber-100 text-amber-700',
                'bg-slate-200 text-slate-700',
                'bg-orange-100 text-orange-700',
                'bg-slate-100 text-slate-500'
            ];

            const leaderboardEl = document.getElementById('liveLeaderboardList');
            if (!top.length) {
                leaderboardEl.innerHTML =
                '<p class="py-6 text-center text-xs text-slate-400">No answers submitted yet.</p>';
            } else {
                leaderboardEl.innerHTML = top.map((s, idx) => `
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full ${rankColors[idx] || rankColors[3]} text-[11px] font-extrabold flex items-center justify-center shrink-0">
                                ${idx + 1}
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-xs font-bold text-slate-900 truncate">ID: ${escapeHtml(s.student_id_num)}</p>
                                    ${s.violations > 0 ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70 shrink-0">${s.violations} violation${s.violations > 1 ? 's' : ''}</span>` : ''}
                                </div>
                                <p class="text-[11px] text-slate-400 truncate">${escapeHtml(s.sub_label)}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-extrabold text-slate-900">${s.correct}/${s.status === 'submitted' || s.status === 'auto_submitted' ? totalQuestions : Math.max(s.answered, s.correct)}</p>
                            <p class="text-[10px] text-slate-400">correct</p>
                        </div>
                    </div>
                `).join('');
            }

            const feed = livePayload.violations_feed || [];
            const feedEl = document.getElementById('liveViolationFeedList');
            if (!feed.length) {
                feedEl.innerHTML = '<p class="py-6 text-center text-xs text-slate-400">No violations recorded yet.</p>';
            } else {
                feedEl.innerHTML = feed.map(v => `
                    <div class="py-3 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-full ${v.auto_submitted ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'} font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                #${escapeHtml(v.avatar_code)}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">ID: ${escapeHtml(v.student_id_num)}</p>
                                <p class="text-[11px] ${v.auto_submitted ? 'text-rose-600 font-semibold' : 'text-slate-500'}">${escapeHtml(v.detail)}</p>
                            </div>
                        </div>
                        <span class="text-[10px] text-slate-400 whitespace-nowrap shrink-0">${escapeHtml(v.time)}</span>
                    </div>
                `).join('');
            }
        }

        function applyPayload(payload) {
            livePayload = payload;
            totalQuestions = Number(payload.total_questions || 1);
            maxViolations = Number(payload.max_violation || 3);
            remainingSeconds = Number(payload.seconds_left || 0);
            renderKpisAndHeader();
            renderLiveStudents();
            renderLeaderboardAndFeed();
            updateCountdownDisplay();
        }

        // Fetch live quiz progress and violations every 3 seconds.
        function pollLiveMonitor() {
            if (isPolling) return;
            isPolling = true;

            fetch(`/teacher/quizzes/${quizId}/live/data`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(res => {
                    if (!res.ok) throw new Error('Polling failed');
                    return res.json();
                })
                .then(data => {
                    applyPayload(data);
                })
                .catch(() => {})
                .finally(() => {
                    isPolling = false;
                });
        }

        function updateCountdownDisplay() {
            const el = document.getElementById('liveCountdownLabel');
            if (!el) return;
            if (!livePayload.is_live || remainingSeconds <= 0) {
                el.textContent = '00:00 left';
                return;
            }
            const mins = Math.floor(remainingSeconds / 60);
            const secs = remainingSeconds % 60;
            el.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')} left`;
        }

        function tickCountdown() {
            if (livePayload.is_live && remainingSeconds > 0) {
                remainingSeconds--;
            }
            updateCountdownDisplay();
        }

        function showLiveToast(msg) {
            const toast = document.getElementById('liveActionToast');
            document.getElementById('liveActionToastText').textContent = msg;
            toast.classList.remove('hidden');
        }

        function openAnnouncementModal() {
            document.getElementById('announcementModal').classList.remove('hidden');
        }

        function closeAnnouncementModal() {
            document.getElementById('announcementModal').classList.add('hidden');
        }

        function submitLiveAnnouncement() {
            const input = document.getElementById('announcementInput');
            const btn = document.getElementById('sendAnnouncementSubmitBtn');
            const msg = input.value.trim();
            if (!msg) return;

            btn.disabled = true;
            fetch(`/teacher/quizzes/${quizId}/live/announcement`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message: msg
                    }),
                })
                .then(res => res.json())
                .then(data => {
                    if (data?.sent) {
                        input.value = '';
                        closeAnnouncementModal();
                        showLiveToast(`Announcement sent to students: "${data.announcement.message}"`);
                    }
                })
                .catch(() => {
                    showLiveToast('Failed to send announcement. Please try again.');
                })
                .finally(() => {
                    btn.disabled = false;
                });
        }

        function openEndQuizModal() {
            document.getElementById('endQuizModal').classList.remove('hidden');
        }

        function closeEndQuizModal() {
            document.getElementById('endQuizModal').classList.add('hidden');
        }

        function confirmEndQuizEarly() {
            const btn = document.getElementById('confirmEndQuizBtn');
            btn.disabled = true;

            fetch(`/teacher/quizzes/${quizId}/live/end`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                })
                .then(res => res.json())
                .then(data => {
                    closeEndQuizModal();
                    if (data?.payload) {
                        applyPayload(data.payload);
                    }
                    showLiveToast('Quiz closed. All active student attempts have been auto-submitted.');
                })
                .catch(() => {
                    showLiveToast('Failed to end quiz early. Please try again.');
                })
                .finally(() => {
                    btn.disabled = false;
                });
        }

        applyPayload(livePayload);
        setInterval(tickCountdown, 1000);
        setInterval(pollLiveMonitor, 3000);
    </script>
@endsection
