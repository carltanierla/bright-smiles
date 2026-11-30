<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timesheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->string('employee_name');
            $table->date('payroll_start');
            $table->date('payroll_end');
            $table->date('payroll_date');
            $table->string('bank_name')->nullable();          // e.g., "Maribank"
            $table->string('account_number')->nullable();     // e.g., "18659694133"
            $table->decimal('hourly_rate', 8, 2)->default(0); // e.g., 6.00
            $table->string('position')->nullable();           // e.g., "IT Virtual Assistant"
            $table->decimal('overtime_hours', 6, 2)->default(0);
            $table->decimal('bonus', 10, 2)->default(0);
            $table->decimal('deductions', 10, 2)->default(0);
            $table->string('prepared_by')->nullable();        // e.g., "Vanessa Bergonia"
            $table->string('approved_by')->nullable();        // e.g., "Dr. Benjamin Tai"
            $table->timestamps();

            $table->index(['admin_id', 'payroll_start', 'payroll_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timesheets');
    }
};