<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Student access:
     *  - student_access_periods : the paid entitlement created when a payment for
     *    semester 1 / semester 2 / full year is verified as PAID. The unique key
     *    (student, academic year, period) is what blocks paying the same period
     *    twice, and the start/end dates are snapshotted so later term edits do
     *    not move an existing entitlement.
     *  - student_access_grants  : temporary access given by an Admin to an
     *    unpaid student (with reason + end date, recorded in audit_logs).
     */
    public function up(): void
    {
        if (! Schema::hasTable('student_access_periods')) {
            Schema::create('student_access_periods', function (Blueprint $table) {
                $table->increments('access_id');
                $table->unsignedInteger('student_id');
                $table->unsignedInteger('academic_year_id')->nullable();
                $table->unsignedInteger('term_id')->nullable();
                // sem1 | sem2 | year
                $table->string('period', 10);
                $table->unsignedInteger('invoice_id')->nullable();
                $table->unsignedInteger('payment_id')->nullable();
                $table->date('starts_on');
                $table->date('ends_on');
                // active | expired | revoked
                $table->string('status', 12)->default('active');
                $table->timestamp('reminded_at')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'academic_year_id', 'period'], 'student_access_periods_unique');
                $table->index(['student_id', 'status'], 'student_access_periods_status_idx');
                $table->index(['status', 'ends_on'], 'student_access_periods_expiry_idx');
            });
        }

        if (! Schema::hasTable('student_access_grants')) {
            Schema::create('student_access_grants', function (Blueprint $table) {
                $table->increments('grant_id');
                $table->unsignedInteger('student_id');
                $table->string('reason', 255);
                $table->date('starts_on');
                $table->date('ends_on');
                $table->unsignedBigInteger('granted_by')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by')->nullable();
                $table->timestamp('reminded_at')->nullable();
                $table->timestamps();

                $table->index(['student_id', 'ends_on'], 'student_access_grants_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_access_grants');
        Schema::dropIfExists('student_access_periods');
    }
};
