<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_recalls', function (Blueprint $table) {
            $table->id();
            $table->integer('year');
            $table->string('month');
            $table->string('patient_num')->nullable();
            $table->string('name');
            $table->string('contact');
            $table->string('details');
            $table->text('notes')->nullable();
            $table->string('status')->default('NP Not Schedul'); 
            $table->string('location')->default('Bunbury');
            $table->string('doctor')->default('Ben Tai');
            $table->text('first_week')->nullable();
            $table->text('second_week')->nullable();
            $table->text('third_week')->nullable();
            $table->text('fourth_week')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_recalls');
    }
};