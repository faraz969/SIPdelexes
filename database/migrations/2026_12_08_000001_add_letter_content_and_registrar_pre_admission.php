<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddLetterContentAndRegistrarPreAdmission extends Migration
{
    public function up()
    {
        Schema::table('admission_form_defaults', function (Blueprint $table) {
            $table->longText('letter_content')->nullable()->after('payment_reference_2');
        });

        Schema::table('admission_form_data', function (Blueprint $table) {
            $table->longText('letter_content_snapshot')->nullable()->after('registrar_signature');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('interview_scheduled_at')->nullable()->after('registrar_reviewed_at');
            $table->text('interview_details')->nullable()->after('interview_scheduled_at');
            $table->string('examination_scheduled_at')->nullable()->after('interview_details');
            $table->text('examination_details')->nullable()->after('examination_scheduled_at');
        });

        // Expand registrar_status enum for interview / examination gates.
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE applications MODIFY COLUMN registrar_status ENUM('pending','interview_required','examination_required','approved','rejected') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down()
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::table('applications')
                ->whereIn('registrar_status', ['interview_required', 'examination_required'])
                ->update(['registrar_status' => 'pending']);

            DB::statement("ALTER TABLE applications MODIFY COLUMN registrar_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'interview_scheduled_at',
                'interview_details',
                'examination_scheduled_at',
                'examination_details',
            ]);
        });

        Schema::table('admission_form_data', function (Blueprint $table) {
            $table->dropColumn('letter_content_snapshot');
        });

        Schema::table('admission_form_defaults', function (Blueprint $table) {
            $table->dropColumn('letter_content');
        });
    }
}
