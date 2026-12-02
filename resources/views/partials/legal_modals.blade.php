<!-- Full Data Privacy Notice Modal (RA 10173) -->
<div id="privacyModal" onclick="if (event.target === this) togglePrivacyModal(false)"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4 hidden">
    <div
        class="bg-white w-full max-w-lg rounded-3xl p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[85vh]">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 shrink-0">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Data Privacy Notice</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Divine Word College of Calapan &bull; RA 10173</p>
            </div>
            <button type="button" onclick="togglePrivacyModal(false)"
                class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
        </div>

        <div class="overflow-y-auto py-4 pr-1 space-y-3.5 text-xs leading-relaxed text-slate-600">
            <p>
                <strong>DWCC QuizGuard</strong> values your privacy and processes personal and academic data in
                compliance with the <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong> and its
                Implementing Rules and Regulations.
            </p>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">1. Information We Collect</h4>
                <ul class="list-disc pl-4 space-y-1">
                    <li><strong>Account Details:</strong> Full name, DWCC email address, school ID number, role, and
                        department/section enrollment.</li>
                    <li><strong>Assessment Data:</strong> Quiz responses, scores, transmuted grades, attempt timestamps,
                        and average time spent per question.</li>
                    <li><strong>Session Integrity Telemetry:</strong> Anti-cheat violation logs (such as tab switching,
                        window focus loss, and full-screen exits) recorded solely during an active quiz attempt.</li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">2. Purpose &amp; Use of Data</h4>
                <p>
                    Collected data is used strictly for academic evaluation, verifying user identity via one-time
                    passcodes (OTP), maintaining examination integrity, generating instructor grade reports, and
                    maintaining system security audit trails.
                </p>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">3. Data Protection &amp; Access</h4>
                <p>
                    Passwords and OTP codes are stored using one-way cryptographic hashing. Access to quiz results and
                    violation logs is restricted by role-based permissions to authorized DWCC instructors and system
                    administrators. QuizGuard does not sell or share your data with third parties for commercial
                    purposes.
                </p>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">4. Retention &amp; Your Rights</h4>
                <p>
                    Assessment records are retained in accordance with DWCC academic record policies. Under RA 10173,
                    you have the right to be informed, to access your records, and to request correction of inaccurate
                    personal information through your instructor or the DWCC administration.
                </p>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 shrink-0">
            <button type="button" onclick="togglePrivacyModal(false)"
                class="w-full py-2.5 bg-[#11422d] hover:bg-[#0d3423] text-white text-xs font-bold rounded-xl transition cursor-pointer">
                I Understand
            </button>
        </div>
    </div>
</div>

<!-- Full Terms & Agreement Modal -->
<div id="termsModal" onclick="if (event.target === this) toggleTermsModal(false)"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4 hidden">
    <div
        class="bg-white w-full max-w-lg rounded-3xl p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[85vh]">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 shrink-0">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Terms &amp; Agreement</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">DWCC QuizGuard Acceptable Use &amp; Exam Policy</p>
            </div>
            <button type="button" onclick="toggleTermsModal(false)"
                class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none cursor-pointer">&times;</button>
        </div>

        <div class="overflow-y-auto py-4 pr-1 space-y-3.5 text-xs leading-relaxed text-slate-600">
            <p>
                By accessing <strong>DWCC QuizGuard</strong> or starting any quiz or examination, you agree to comply
                with the following terms and conditions set by <strong>Divine Word College of Calapan</strong>:
            </p>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">1. Authorized Account Use</h4>
                <p>
                    Your DWCC QuizGuard account and OTP verification codes are strictly personal. Sharing credentials,
                    impersonating another student, or allowing someone else to take an assessment on your behalf is
                    prohibited.
                </p>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">2. Examination Conduct &amp; Monitoring</h4>
                <ul class="list-disc pl-4 space-y-1">
                    <li>Remain on the active quiz tab and keep your browser in full-screen mode (when required) until
                        you submit.</li>
                    <li>Do not switch tabs, open unauthorized applications, copy/paste exam content, or use external
                        aids unless explicitly permitted by your instructor.</li>
                    <li>Automated monitoring logs tab switches, window focus loss, and full-screen exits. Exceeding the
                        quiz's maximum violation limit will <strong>automatically submit</strong> your attempt.</li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">3. Academic Integrity &amp; Sanctions</h4>
                <p>
                    All violation logs are timestamped and visible to your instructor. Confirmed breaches of academic
                    honesty may result in score invalidation or disciplinary action under the DWCC Student Handbook.
                </p>
            </div>

            <div>
                <h4 class="font-bold text-slate-800 mb-1">4. Technical Issues</h4>
                <p>
                    If you experience a power outage, network disconnection, or browser crash during an exam, notify
                    your instructor immediately so your attempt logs can be reviewed.
                </p>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 shrink-0">
            <button type="button" onclick="toggleTermsModal(false)"
                class="w-full py-2.5 bg-[#11422d] hover:bg-[#0d3423] text-white text-xs font-bold rounded-xl transition cursor-pointer">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    function togglePrivacyModal(show) {
        const modal = document.getElementById('privacyModal');
        if (!modal) return;
        modal.classList.toggle('hidden', !show);
    }

    function toggleTermsModal(show) {
        const modal = document.getElementById('termsModal');
        if (!modal) return;
        modal.classList.toggle('hidden', !show);
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            togglePrivacyModal(false);
            toggleTermsModal(false);
        }
    });
</script>
