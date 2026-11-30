<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->string('start_time', 10)->nullable()->after('end_date'); // e.g., "09:00"
            $table->string('end_time', 10)->nullable()->after('start_time'); // e.g., "12:00"
            $table->decimal('total_hours', 6, 2)->default(8.00)->after('total_days');
        });
    }

    public function down(): void
    {
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time', 'total_hours']);
        });
    }
};