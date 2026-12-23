<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resit_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('pass_mark', 5, 2)->default(50);
            $table->decimal('resit_fee', 10, 2)->default(0);
            $table->string('resit_mode', 20)->default('exam_only'); // exam_only | full_course
            $table->boolean('grades_capped')->default(false);
            $table->string('cap_grade', 10)->default('D');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        DB::table('resit_settings')->insert([
            'pass_mark' => 50,
            'resit_fee' => 0,
            'resit_mode' => 'exam_only',
            'grades_capped' => false,
            'cap_grade' => 'D',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('resit_examination_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('academic_year', 50);
            $table->string('semester', 50);
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->dateTime('exam_starts_at')->nullable();
            $table->text('venue_notes')->nullable();
            $table->string('status', 20)->default('draft'); // draft | open | closed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('resit_pools', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resit_examination_period_id');
            $table->unsignedBigInteger('course_id');
            $table->string('original_academic_year', 50);
            $table->string('original_semester', 50);
            $table->unsignedBigInteger('course_result_sheet_id')->nullable();
            $table->timestamps();

            $table->unique(
                ['resit_examination_period_id', 'course_id', 'original_academic_year', 'original_semester'],
                'resit_pools_period_course_sitting_unique'
            );
            $table->foreign('resit_examination_period_id')->references('id')->on('resit_examination_periods')->onDelete('cascade');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
        });

        Schema::create('resit_eligibilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resit_pool_id')->nullable();
            $table->unsignedBigInteger('resit_examination_period_id')->nullable();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('course_result_record_id');
            $table->unsignedBigInteger('course_result_sheet_id');
            $table->unsignedInteger('attempt_number')->default(1);
            $table->decimal('original_class_mark', 8, 2)->nullable();
            $table->decimal('original_exam_mark', 8, 2)->nullable();
            $table->decimal('original_final_mark', 8, 2)->nullable();
            $table->string('original_grade', 10)->nullable();
            $table->decimal('pass_mark_used', 5, 2);
            $table->string('resit_mode', 20)->default('exam_only');
            $table->boolean('grades_capped')->default(false);
            $table->string('cap_grade', 10)->nullable();
            $table->string('status', 30)->default('eligible');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->timestamp('eligible_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'course_result_record_id', 'attempt_number'], 'resit_elig_student_record_attempt_unique');
            $table->index(['student_id', 'status']);
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
        });

        Schema::create('resit_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resit_eligibility_id')->unique();
            $table->string('confirmation_number')->unique();
            $table->timestamp('registered_at')->nullable();
            $table->string('attendance', 20)->default('pending'); // pending | present | absent
            $table->timestamps();

            $table->foreign('resit_eligibility_id')->references('id')->on('resit_eligibilities')->onDelete('cascade');
        });

        Schema::create('resit_result_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resit_eligibility_id')->unique();
            $table->decimal('class_mark', 8, 2)->nullable();
            $table->decimal('exam_mark', 8, 2)->nullable();
            $table->decimal('final_mark', 8, 2)->nullable();
            $table->string('grade', 10)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->decimal('credit_hours', 8, 2)->nullable();
            $table->decimal('quality_points', 8, 2)->nullable();
            $table->boolean('is_capped')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->timestamps();

            $table->foreign('resit_eligibility_id')->references('id')->on('resit_eligibilities')->onDelete('cascade');
        });

        Schema::create('resit_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resit_eligibility_id')->nullable();
            $table->unsignedBigInteger('resit_examination_period_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 80);
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resit_audit_logs');
        Schema::dropIfExists('resit_result_records');
        Schema::dropIfExists('resit_registrations');
        Schema::dropIfExists('resit_eligibilities');
        Schema::dropIfExists('resit_pools');
        Schema::dropIfExists('resit_examination_periods');
        Schema::dropIfExists('resit_settings');
    }
};
