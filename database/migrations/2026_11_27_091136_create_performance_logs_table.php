<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('record_type', ['coaching', 'ncr'])->default('coaching');
            $table->string('ncr_number', 50)->nullable()->index();
            $table->date('review_date')->index();
            $table->string('staff_name', 120)->index();
            $table->string('staff_code', 10);
            $table->string('reviewer_name', 120)->nullable();
            $table->string('reviewer_code', 10);
            $table->string('material_guide', 255)->nullable();
            $table->string('topic_title', 255);
            $table->text('performance_concerns');
            $table->json('actionable_steps');
            $table->text('improvement_area')->nullable();
            $table->text('workload_balance')->nullable();
            $table->text('employee_feedback')->nullable();
            $table->text('manager_feedback')->nullable();
            $table->date('follow_up_date')->nullable()->index();
            $table->enum('status', ['open', 'follow_up', 'resolved'])->default('open')->index();
            $table->enum('severity', ['low', 'medium', 'high'])->default('medium');
            $table->json('attachments')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_logs');
    }
};