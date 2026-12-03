<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('attempts', 'appeal_status')) {
                $table->string('appeal_status', 20)->nullable()->after('violation_count');
            }
            if (!Schema::hasColumn('attempts', 'appeal_reason')) {
                $table->text('appeal_reason')->nullable()->after('appeal_status');
            }
            if (!Schema::hasColumn('attempts', 'appeal_submitted_at')) {
                $table->timestamp('appeal_submitted_at')->nullable()->after('appeal_reason');
            }
            if (!Schema::hasColumn('attempts', 'appeal_reviewed_at')) {
                $table->timestamp('appeal_reviewed_at')->nullable()->after('appeal_submitted_at');
            }
            if (!Schema::hasColumn('attempts', 'teacher_remarks')) {
                $table->string('teacher_remarks', 255)->nullable()->after('appeal_reviewed_at');
            }
            if (!Schema::hasColumn('attempts', 'retake_until')) {
                $table->timestamp('retake_until')->nullable()->after('teacher_remarks');
            }
        });
    }

    public function down(): void
    {
        $columns = [
            'appeal_status',
            'appeal_reason',
            'appeal_submitted_at',
            'appeal_reviewed_at',
            'teacher_remarks',
            'retake_until',
        ];

        $existing = array_filter($columns, fn ($col) => Schema::hasColumn('attempts', $col));

        if (!empty($existing)) {
            Schema::table('attempts', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
