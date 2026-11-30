<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->date('log_date');
            $table->string('clock_in', 30)->nullable();     // e.g., "08:00" or "SICK LEAVE"
            $table->string('break_out', 30)->nullable();    // e.g., "12:00" or "-"
            $table->string('break_in', 30)->nullable();     // e.g., "01:00" or "-"
            $table->string('clock_out', 30)->nullable();    // e.g., "05:00" or "-"
            $table->decimal('total_hours', 6, 2)->default(0);
            $table->string('punctuality_status', 30)->default('On Time'); // On Time, Late, Completed, Leave
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
    }
};