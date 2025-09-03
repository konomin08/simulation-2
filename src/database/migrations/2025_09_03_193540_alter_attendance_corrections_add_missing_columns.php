<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table) {

            if (!Schema::hasColumn('attendance_corrections', 'attendance_id')) {
                $table->foreignId('attendance_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('attendances')
                      ->cascadeOnDelete();
                $table->index('attendance_id');
            }
            if (!Schema::hasColumn('attendance_corrections', 'user_id')) {
                $table->foreignId('user_id')
                      ->nullable()
                      ->after('attendance_id')
                      ->constrained('users')
                      ->cascadeOnDelete();
                $table->index('user_id');
            }
            if (!Schema::hasColumn('attendance_corrections', 'req_clock_in_at')) {
                $table->dateTime('req_clock_in_at')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('attendance_corrections', 'req_clock_out_at')) {
                $table->dateTime('req_clock_out_at')->nullable()->after('req_clock_in_at');
            }
            if (!Schema::hasColumn('attendance_corrections', 'req_breaks')) {
                $table->json('req_breaks')->nullable()->after('req_clock_out_at');
            }
            if (!Schema::hasColumn('attendance_corrections', 'note')) {
                $table->text('note')->after('req_breaks');
            }
            if (!Schema::hasColumn('attendance_corrections', 'status')) {
                $table->string('status')->default('pending')->after('note');
                $table->index(['attendance_id', 'status']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_corrections', 'status')) {
                $table->dropIndex(['attendance_id', 'status']); // 複合index
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('attendance_corrections', 'note')) {
                $table->dropColumn('note');
            }
            if (Schema::hasColumn('attendance_corrections', 'req_breaks')) {
                $table->dropColumn('req_breaks');
            }
            if (Schema::hasColumn('attendance_corrections', 'req_clock_out_at')) {
                $table->dropColumn('req_clock_out_at');
            }
            if (Schema::hasColumn('attendance_corrections', 'req_clock_in_at')) {
                $table->dropColumn('req_clock_in_at');
            }
            if (Schema::hasColumn('attendance_corrections', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            }
            if (Schema::hasColumn('attendance_corrections', 'attendance_id')) {
                $table->dropForeign(['attendance_id']);
                $table->dropIndex(['attendance_id']);
                $table->dropColumn('attendance_id');
            }
        });
    }
};
