<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Section;
use App\Models\SectionStudent;
use App\Models\Subject;
use App\Models\User;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SectionController extends Controller
{
    // Display all sections owned by the logged-in teacher.
    public function index(Request $request)
    {
        $query = Section::where('teacher_id', Auth::id())
            ->with('subject')
            ->withCount('students');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('section_name', 'like', "%$q%");
        }

        $sections = $query->orderBy('section_name')->paginate(15)->withQueryString();
        $subjects = Subject::where('teacher_id', Auth::id())
            ->where('status', 'active')
            ->orderBy('subject_code')
            ->get();

        return view('teacher.sections', [
            'sections' => $sections,
            'subjects' => $subjects,
        ]);
    }

    // Normalize section name into uppercase before uniqueness check and store
    public function store(Request $request)
    {
        $request->merge([
            'section_name' => strtoupper(trim((string) $request->section_name)),
        ]);

        $request->validate([
            'subject_id'   => 'required|integer|exists:subjects,subject_id',
            'section_name' => [
                'required',
                'string',
                'max:45',
                Rule::unique('sections')->where(fn($q) => $q->where('teacher_id', Auth::id())->where('subject_id', $request->subject_id)),
            ],
        ], [
            'section_name.unique' => 'A section with this name already exists for the selected subject.',
        ]);

        Section::create([
            'teacher_id'   => Auth::id(),
            'subject_id'   => $request->subject_id,
            'section_name' => $request->section_name,
            'status'       => 'active',
            'is_locked'    => 0,
        ]);

        return back()->with('success', 'Section created successfully.');
    }

    // Validate and update an existing class section.
    public function update(Request $request, $id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        $request->merge([
            'section_name' => strtoupper(trim((string) $request->section_name)),
        ]);

        $request->validate([
            'subject_id'   => 'required|integer',
            'section_name' => [
                'required',
                'string',
                'max:45',
                Rule::unique('sections', 'section_name')
                    ->ignore($section->section_id, 'section_id')
                    ->where(fn($q) => $q->where('teacher_id', Auth::id())->where('subject_id', $request->subject_id)),
            ],
        ], [
            'section_name.unique' => 'A section with this name already exists for the selected subject.',
        ]);

        // Ensure the selected subject belongs to this teacher.
        $subject = Subject::where('subject_id', $request->subject_id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        $section->update([
            'subject_id'   => $subject->subject_id,
            'section_name' => $request->section_name,
        ]);

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'SECTION_UPDATED',
            'Updated section: ' . $section->section_name
        );

        return redirect('/teacher/sections')->with('success', 'Section updated successfully.');
    }

    // Lock or unlock enrollment for a class section.
    public function toggleLock($id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        $section->update([
            'is_locked' => !$section->is_locked,
        ]);

        $state = $section->is_locked ? 'LOCKED' : 'UNLOCKED';

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'SECTION_' . $state,
            $state . ' section: ' . $section->section_name
        );

        return back()->with('success', 'Section is now ' . strtolower($state) . '.');
    }

    // Toggle a section status between active and inactive.
    public function toggleStatus($id)
    {
        $section = Section::with('subject')
            ->where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        $newStatus = $section->status === 'active' ? 'inactive' : 'active';

        if ($newStatus === 'active' && $section->subject && $section->subject->status !== 'active') {
            return back()->with('error', 'Cannot activate section while its parent subject is inactive.');
        }

        if ($newStatus === 'inactive') {
            $now = now();

            // Block section deactivation if active quizzes exist.
            $blockingQuiz = Quiz::where('section_id', $section->section_id)
                ->where('teacher_id', Auth::id())
                ->where(function ($q) use ($now) {
                    $q->where(function ($open) use ($now) {
                        $open->where('status', 'active')
                            ->where(function ($w) use ($now) {
                                $w->whereNull('closed_at')
                                    ->orWhere('closed_at', '>=', $now);
                            });
                    })->orWhereHas('attempts', fn($att) => $att->where('status', 'in_progress'));
                })
                ->first();

            if ($blockingQuiz) {
                return back()->with(
                    'error',
                    'Cannot deactivate section ' . $section->section_name . ' while "' . $blockingQuiz->title . '" is still active or ongoing. Please deactivate or end the quiz first.'
                );
            }
        }

        DB::transaction(function () use ($section, $newStatus) {
            $section->update(['status' => $newStatus]);

            if ($newStatus === 'inactive') {
                Quiz::where('section_id', $section->section_id)
                    ->where('teacher_id', Auth::id())
                    ->update(['status' => 'inactive']);
            }
        });

        return back()->with('success', 'Section is now ' . $newStatus . '.');
    }

    // Show all students enrolled in this class section.
    public function students(Request $request, $id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->with('subject')
            ->firstOrFail();

        $enrolledQuery = $section->students();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $enrolledQuery->where(function ($w) use ($q) {
                $w->where('first_name', 'like', "%$q%")
                    ->orWhere('last_name', 'like', "%$q%")
                    ->orWhere('school_id_num', 'like', "%$q%")
                    ->orWhere('dwcc_email', 'like', "%$q%");
            });
        }

        $enrolledStudents = $enrolledQuery->orderBy('last_name')->paginate(20)->withQueryString();

        // Get active students not yet enrolled in this section.
        $enrolledIds = $section->sectionStudents()->pluck('student_id');
        $availableStudents = User::where('role', 'student')
            ->where('status', 'active')
            ->whereNotIn('user_id', $enrolledIds)
            ->orderBy('last_name')
            ->get();

        return view('teacher.section_students', [
            'section'           => $section,
            'enrolledStudents'  => $enrolledStudents,
            'availableStudents' => $availableStudents,
        ]);
    }

    // Enroll one or more active students into this section.
    public function enrollStudent(Request $request, $id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        if ($section->is_locked) {
            return back()->withErrors(['section' => 'This section is locked. Unlock it first to enroll students.']);
        }

        $request->validate([
            'student_ids'   => 'required_without:student_id|array|min:1',
            'student_ids.*' => 'integer',
            'student_id'    => 'nullable|integer',
        ], [
            'student_ids.required_without' => 'Please select at least one student to enroll.',
        ]);

        $ids = collect($request->input('student_ids', []))
            ->when($request->filled('student_id'), fn($c) => $c->push($request->student_id))
            ->map(fn($v) => (int) $v)
            ->filter()
            ->unique()
            ->values();

        $students = User::whereIn('user_id', $ids)
            ->where('role', 'student')
            ->where('status', 'active')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors(['student_ids' => 'No valid active students selected.']);
        }

        $addedCount = 0;

        DB::transaction(function () use ($section, $students, &$addedCount) {
            foreach ($students as $student) {
                $record = SectionStudent::firstOrCreate([
                    'section_id' => $section->section_id,
                    'student_id' => $student->user_id,
                ]);

                if ($record->wasRecentlyCreated) {
                    $addedCount++;
                }
            }
        });

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'STUDENT_ENROLLED',
            "Enrolled {$addedCount} student(s) in section {$section->section_name}"
        );

        return back()->with('success', $addedCount . ' ' . \Illuminate\Support\Str::plural('student', $addedCount) . ' enrolled into section.');
    }

    // Download sample CSV roster template for section enrollment.
    public function downloadImportTemplate($id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', $section->section_name) . '_roster_template.csv';
        $content  = "school_id_num,dwcc_email\n202300101,student1@dwcc.edu.ph\n202300102,\n";

        return response($content, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    // Bulk import enrolled students from CSV or Excel.
    public function importStudents(Request $request, $id)
    {
        $section = Section::where('section_id', $id)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        if ($section->is_locked) {
            return back()->withErrors(['section' => 'This section is locked. Unlock it first to import students.']);
        }

        $request->validate([
            'roster_file' => 'required|file|mimes:csv,txt,xlsx|max:4096',
        ], [
            'roster_file.mimes' => 'Please upload a valid .csv, .txt, or .xlsx roster file.',
        ]);

        $file = $request->file('roster_file');
        $ext  = strtolower($file->getClientOriginalExtension());
        $rows = $this->parseRosterFile($file->getRealPath(), $ext);

        if (empty($rows)) {
            return back()->withErrors(['roster_file' => 'The uploaded roster file is empty or unreadable.']);
        }

        // Detect optional header row and map ID/email columns.
        $firstRow = array_map(fn($v) => strtolower(trim((string) $v)), $rows[0]);
        $firstRow[0] = ltrim($firstRow[0] ?? '', "\xEF\xBB\xBF");

        $idColAliases    = ['school_id_num', 'school_id', 'student_id', 'id_number', 'id_num', 'id'];
        $emailColAliases = ['dwcc_email', 'email', 'student_email'];

        $idColIdx    = null;
        $emailColIdx = null;

        foreach ($firstRow as $idx => $colName) {
            if ($idColIdx === null && in_array($colName, $idColAliases, true)) {
                $idColIdx = $idx;
            }
            if ($emailColIdx === null && in_array($colName, $emailColAliases, true)) {
                $emailColIdx = $idx;
            }
        }

        $hasHeader = ($idColIdx !== null || $emailColIdx !== null);
        $startIdx  = $hasHeader ? 1 : 0;
        if (!$hasHeader) {
            $idColIdx = 0;
        }

        $enrolledCount   = 0;
        $alreadyCount    = 0;
        $warnings        = [];

        DB::transaction(function () use ($rows, $startIdx, $idColIdx, $emailColIdx, $section, &$enrolledCount, &$alreadyCount, &$warnings) {
            for ($i = $startIdx; $i < count($rows); $i++) {
                $row     = $rows[$i];
                $lineNum = $i + 1;

                if (count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $rawId    = $idColIdx !== null ? trim((string) ($row[$idColIdx] ?? '')) : '';
                $rawEmail = $emailColIdx !== null ? trim((string) ($row[$emailColIdx] ?? '')) : '';

                // Support headerless single-column files containing email addresses.
                if ($emailColIdx === null && str_contains($rawId, '@')) {
                    $rawEmail = $rawId;
                    $rawId    = '';
                }

                $student = null;
                if ($rawId !== '' && ctype_digit($rawId)) {
                    $student = User::where('school_id_num', (int) $rawId)
                        ->where('role', 'student')
                        ->first();
                }

                if (!$student && $rawEmail !== '') {
                    $student = User::where('dwcc_email', $rawEmail)
                        ->where('role', 'student')
                        ->first();
                }

                if (!$student) {
                    $identifier = $rawId !== '' ? $rawId : $rawEmail;
                    $warnings[] = "Row {$lineNum}: Student \"{$identifier}\" was not found in the system.";
                    continue;
                }

                if ($student->status !== 'active') {
                    $warnings[] = "Row {$lineNum}: Student {$student->school_id_num} is {$student->status} (must be active).";
                    continue;
                }

                $record = SectionStudent::firstOrCreate([
                    'section_id' => $section->section_id,
                    'student_id' => $student->user_id,
                ]);

                if ($record->wasRecentlyCreated) {
                    $enrolledCount++;
                } else {
                    $alreadyCount++;
                }
            }
        });

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'STUDENTS_IMPORTED',
            "Imported {$enrolledCount} student(s) into section {$section->section_name}"
        );

        $summary = "{$enrolledCount} student(s) enrolled";
        if ($alreadyCount > 0) {
            $summary .= ", {$alreadyCount} already enrolled";
        }
        if (!empty($warnings)) {
            $summary .= ', ' . count($warnings) . ' skipped';
        }
        $summary .= '.';

        $redirect = back()->with('success', $summary);
        if (!empty($warnings)) {
            $redirect->with('import_warnings', array_slice($warnings, 0, 15));
        }

        return $redirect;
    }

    // Parse uploaded CSV or XLSX rows into arrays.
    private function parseRosterFile(string $path, string $ext): array
    {
        if ($ext === 'xlsx') {
            return $this->parseXlsxRows($path);
        }

        $rows = [];
        if (($handle = fopen($path, 'r')) !== false) {
            while (($data = fgetcsv($handle)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);
        }

        return $rows;
    }

    // Read rows from the first XLSX worksheet.
    private function parseXlsxRows(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) {
            return [];
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sst = @simplexml_load_string($sharedXml);
            if ($sst && isset($sst->si)) {
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (!$sheet || !isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $rowVals = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIdx = 0;
                for ($k = 0; $k < strlen($colLetters); $k++) {
                    $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$k])) - 64);
                }
                $colIdx = max(0, $colIdx - 1);

                $type = (string) ($cell['t'] ?? '');
                $val  = isset($cell->v) ? (string) $cell->v : '';
                if ($type === 's' && isset($sharedStrings[(int) $val])) {
                    $val = $sharedStrings[(int) $val];
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                }

                $rowVals[$colIdx] = $val;
            }
            if (!empty($rowVals)) {
                ksort($rowVals);
                $maxIdx = max(array_keys($rowVals));
                $normalized = [];
                for ($c = 0; $c <= $maxIdx; $c++) {
                    $normalized[] = $rowVals[$c] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    // Remove an enrolled student from this class section.
    public function removeStudent($sectionId, $studentId)
    {
        $section = Section::where('section_id', $sectionId)
            ->where('teacher_id', Auth::id())
            ->firstOrFail();

        SectionStudent::where('section_id', $section->section_id)
            ->where('student_id', $studentId)
            ->delete();

        ActivityLog::record(
            Auth::user()->school_id_num,
            Auth::user()->role,
            'STUDENT_REMOVED',
            'Removed student ID ' . $studentId . ' from section ' . $section->section_name
        );

        return back()->with('success', 'Student removed from section.');
    }
}
