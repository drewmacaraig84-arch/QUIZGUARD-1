<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuestionController extends Controller
{
    // Retrieve enrolled section and subject IDs for student
    private function getStudentEnrollments(int $studentId)
    {
        if ($studentId <= 0) {
            return ['section_ids' => collect(), 'subject_ids' => collect()];
        }

        $pivotTable = Schema::hasTable('section_students') ? 'section_students' : 'section_student';

        if (!Schema::hasTable($pivotTable) || !Schema::hasTable('sections')) {
           return ['section_ids' => collect(), 'subject_ids' => collect()];
        }

        $rows = DB::table($pivotTable)
            ->join('sections', "{$pivotTable}.section_id", '=', 'sections.section_id')
            ->where("{$pivotTable}.student_id", $studentId)
            ->select('sections.section_id', 'sections.subject_id')
            ->get();

        return [
            'section_ids' => $rows->pluck('section_id')->filter()->unique()->values(),
            'subject_ids' => $rows->pluck('subject_id')->filter()->unique()->values(),
        ];
    }

     // Check if student may access a reviewer bank.
    private function isBankReviewableForStudent(int $bankId, $enrolledSectionIds): bool
    {
        $now = now();

        $quizzesForBank = Quiz::where('bank_id', $bankId)->get();

        // Standalone study banks without linked quizzes stay accessible.
        if ($quizzesForBank->isEmpty()) {
            return true;
        }

        // Scope to student section quizzes when available.
        $sectionQuizzes = $enrolledSectionIds->isNotEmpty()
            ? $quizzesForBank->whereIn('section_id', $enrolledSectionIds)
            : collect();

        $relevantQuizzes = $sectionQuizzes->isNotEmpty() ? $sectionQuizzes : $quizzesForBank;

        // Block bank if any relevant quiz is still open.
        $hasOngoingQuiz = $relevantQuizzes->contains(function ($q) use ($now) {
            return $q->status === 'active' && (!$q->closed_at || $q->closed_at->gt($now));
        });

        if ($hasOngoingQuiz) {
            return false;
        }

        // Allow bank only if a closed quiz permits review.
        return $relevantQuizzes->contains(function ($q) use ($now) {
            $isEnded = $q->status !== 'active' || ($q->closed_at && $q->closed_at->lte($now));
            return $isEnded && (bool) $q->allow_review;
        });
    }

    // Display reviewer sets permitted by closed reviewable quizzes
    public function reviewerIndex(Request $request)
    {
        $user = Auth::user();
        $studentId = (int) ($user->user_id ?? $user->id ?? 0);
        $enrollments = $this->getStudentEnrollments($studentId);
        $enrolledSubjectIds = $enrollments['subject_ids'];
        $enrolledSectionIds = $enrollments['section_ids'];

        // Fetch banks only if enrolled, otherwise empty collection
        $reviewerSets = $enrolledSubjectIds->isNotEmpty()
            ? QuestionBank::with(['subject', 'teacher'])
            ->withCount(['questions' => fn($q) => $q->where('status', 'active')])
            ->where('status', 'active')
            ->whereIn('subject_id', $enrolledSubjectIds)
            ->orderByDesc('uploaded_at')
            ->get()
            ->filter(fn($bank) => $this->isBankReviewableForStudent((int) $bank->bank_id, $enrolledSectionIds))
            ->values()
            : collect();

        return view('student.reviewer', [
            'reviewerSets' => $reviewerSets,
        ]);
    }

    // Authorize student access and load reviewer practice questions
    public function practiceSet($bankId)
    {
        $user = Auth::user();
        $studentId = (int) ($user->user_id ?? $user->id ?? 0);
        $enrollments = $this->getStudentEnrollments($studentId);
        $enrolledSubjectIds = $enrollments['subject_ids'];
        $enrolledSectionIds = $enrollments['section_ids'];

        $bank =$enrolledSubjectIds->isNotEmpty()
            ? QuestionBank::with(['subject', 'teacher'])
                ->where('bank_id', $bankId)
                ->where('status', 'active')
                ->whereIn('subject_id', $enrolledSubjectIds)
                ->first()
            : null;

        if (!$bank || !$this->isBankReviewableForStudent((int) $bank->bank_id, $enrolledSectionIds)) {
            return redirect()->route('student.reviewer')
                ->with('error', 'This reviewer set is not available for review right now.');
        }

        $questions = Question::where('bank_id', $bank->bank_id)
            ->where('status', 'active')
            ->inRandomOrder()
            ->get();

        return view('student.practice', [
            'bank'      => $bank,
            'questions' => $questions,
        ]);
    }

    // Fetch and optionally shuffle questions for quiz attempt
    public static function getQuizQuestions(?Quiz $quiz)
    {
        if (!$quiz) {
            return collect();
        }

        $query = Question::where('bank_id', $quiz->bank_id)
            ->where('status', 'active');

        if ($quiz->shuffle_questions) {
            $query->inRandomOrder();
        } else {
            $query->orderBy('question_id');
        }

        if ($quiz->number_of_questions) {
            $query->limit((int) $quiz->number_of_questions);
        }

        $questions = $query->get();

        if ($quiz->shuffle_answers) {
            $questions->transform(fn($question) => self::shuffleQuestionOptions($question));
        }

        return $questions;
    }

    // Shuffle answer options while preserving associative letter keys
    private static function shuffleQuestionOptions(Question $question): Question
    {
        $options = is_array($question->options)
            ? $question->options
            : json_decode($question->options ?? '', true);

        if (is_array($options) && count($options) > 1) {
            $keys = array_keys($options);
            shuffle($keys);
            $shuffled = [];
            foreach ($keys as $key) {
                $shuffled[$key] = $options[$key];
            }
            $question->options = is_array($question->getRawOriginal('options'))
                ? $shuffled
                : json_encode($shuffled);
        }

        return $question;
    }
}
