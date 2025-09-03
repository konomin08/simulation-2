<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendance_breaks', function (Blueprint $table) {

            if (!Schema::hasColumn('attendance_breaks', 'attendance_id')) {

                $table->foreignId('attendance_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('attendances')
                      ->cascadeOnDelete();
                $table->index('attendance_id');
            }
            if (!Schema::hasColumn('attendance_breaks', 'start_at')) {
                $table->dateTime('start_at')->nullable()->after('attendance_id');
            }
            if (!Schema::hasColumn('attendance_breaks', 'end_at')) {
                $table->dateTime('end_at')->nullable()->after('start_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_breaks', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_breaks', 'attendance_id')) {
                $table->dropForeign(['attendance_id']);
                $table->dropIndex(['attendance_id']);
                $table->dropColumn('attendance_id');
            }
            if (Schema::hasColumn('attendance_breaks', 'start_at')) {
                $table->dropColumn('start_at');
            }
            if (Schema::hasColumn('attendance_breaks', 'end_at')) {
                $table->dropColumn('end_at');
            }
        });
    }
};
