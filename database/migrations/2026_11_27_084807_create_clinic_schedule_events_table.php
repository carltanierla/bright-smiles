<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_schedule_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('category', [
                'holiday',
                'school_break',
                'dr_kim_pang',
                'dr_tai_away',
                'applecross_day',
            ])->index();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_schedule_events');
    }
};