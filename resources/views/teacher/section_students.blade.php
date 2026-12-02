@extends('shared_layouts.teacher')

@section('title', 'Section Students')

@section('content')
    <!-- Header and Back Link -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <a href="{{ route('teacher.sections') }}" class="text-xs font-medium text-emerald-700 hover:underline">&larr; Back
                to Sections</a>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-1">
                {{ $section->section_name }} — Enrolled Students
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Subject: {{ $section->subject?->subject_code }} ({{ $section->subject?->subject_name }})
            </p>
        </div>

        <!-- Enroll Student Form -->
        @if (!$section->is_locked)
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('teacher.sections.enroll', $section->section_id) }}"
                    class="flex items-center gap-2">
                    @csrf
                    <select name="student_id" required
                        class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs min-w-[240px]">
                        <option value="">Select student to enroll...</option>
                        @foreach ($availableStudents as $student)
                            <option value="{{ $student->user_id }}">
                                {{ $student->school_id_num }} — {{ $student->last_name }}, {{ $student->first_name }}
                                ({{ $student->department }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="px-4 py-2 bg-[#11422d] hover:bg-[#0d3423] text-white rounded-xl text-xs font-medium">
                        + Enroll
                    </button>
                </form>
                <button type="button" onclick="openImportRosterModal()"
                    class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold shadow-xs cursor-pointer">
                    Import Roster
                </button>
            </div>
        @else
            <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-xs font-medium">
                Section Locked (Unlock to add students)
            </span>
        @endif
    </div>

    @if (session('import_warnings'))
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 space-y-1">
            <p class="font-bold">Some rows from your roster file were skipped:</p>
            <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                @foreach (session('import_warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Search Enrolled Students -->
    <form method="GET" action="{{ route('teacher.sections.students', $section->section_id) }}"
        class="mb-6 flex items-center gap-3">
        <input type="text" name="q" value="{{ request('q') }}"
            placeholder="Search enrolled student by name, ID, or email..."
            class="w-full sm:w-80 bg-white text-xs text-slate-700 px-4 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-600 focus:outline-none shadow-xs">
        <button type="submit" class="px-4 py-2 bg-[#11422d] text-white rounded-xl text-xs font-medium">Search</button>
    </form>

    <!-- Enrolled Students Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-400 border-b border-slate-100 bg-slate-50/50">
                        <th class="py-3.5 px-6 font-medium">School ID</th>
                        <th class="py-3.5 px-6 font-medium">Student Name</th>
                        <th class="py-3.5 px-6 font-medium">DWCC Email</th>
                        <th class="py-3.5 px-6 font-medium">Department</th>
                        <th class="py-3.5 px-6 font-medium text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($enrolledStudents as $student)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6 font-semibold text-slate-900">{{ $student->school_id_num }}</td>
                            <td class="py-3.5 px-6 font-bold text-slate-900">{{ $student->last_name }},
                                {{ $student->first_name }}</td>
                            <td class="py-3.5 px-6 text-slate-600">{{ $student->dwcc_email }}</td>
                            <td class="py-3.5 px-6 text-slate-600">{{ $student->department }}</td>
                            <td class="py-3.5 px-6 text-right">
                                <form method="POST"
                                    action="{{ route('teacher.sections.remove', [$section->section_id, $student->user_id]) }}"
                                    onsubmit="return confirm('Remove this student from the section?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-slate-400">No students enrolled in this
                                section yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <div>Showing {{ $enrolledStudents->firstItem() ?? 0 }}-{{ $enrolledStudents->lastItem() ?? 0 }} of
                {{ $enrolledStudents->total() }} students</div>
            <div>{{ $enrolledStudents->links() }}</div>
        </div>
    </div>

    <div id="importRosterModal"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4 hidden">
        <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900">Import Student Roster</h3>
                <button type="button" onclick="closeImportRosterModal()"
                    class="text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">&times;</button>
            </div>

            <p class="text-xs text-slate-500 leading-relaxed">
                Upload a <strong>.csv</strong>, <strong>.txt</strong>, or <strong>.xlsx</strong> class list containing
                <code>school_id_num</code> (and/or <code>dwcc_email</code>) columns. Only active student accounts in
                QuizGuard will be enrolled into <strong>{{ $section->section_name }}</strong>.
            </p>

            <div class="flex items-center justify-between bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5">
                <span class="text-[11px] text-slate-600">Need the exact format?</span>
                <a href="{{ route('teacher.sections.template', $section->section_id) }}"
                    class="text-[11px] font-bold text-[#11422d] hover:underline">
                    Download Sample CSV
                </a>
            </div>

            <form method="POST" action="{{ route('teacher.sections.import', $section->section_id) }}"
                enctype="multipart/form-data" class="space-y-4"
                onsubmit="document.getElementById('importRosterSubmitBtn').disabled = true;">
                @csrf
                <div>
                    <input type="file" name="roster_file" accept=".csv,.txt,.xlsx" required
                        class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#11422d] hover:file:bg-emerald-100 border border-slate-200 rounded-xl p-1.5">
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="closeImportRosterModal()"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="importRosterSubmitBtn"
                        class="px-4 py-2 rounded-xl bg-[#11422d] hover:bg-[#0d3423] disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                        Import Students
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openImportRosterModal() {
            document.getElementById('importRosterModal').classList.remove('hidden');
        }

        function closeImportRosterModal() {
            document.getElementById('importRosterModal').classList.add('hidden');
        }
    </script>
@endsection
