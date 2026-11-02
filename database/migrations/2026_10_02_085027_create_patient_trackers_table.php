<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_trackers', function (Blueprint $table) {
            $table->id();
            $table->string('patient_id')->nullable();
            $table->string('agent')->nullable();
            $table->string('client_name');
            $table->string('quotes_given')->nullable();
            $table->date('date_of_appointment')->nullable();
            $table->decimal('deposit', 10, 2)->nullable()->default(0.00);
            $table->string('product_service')->nullable();
            $table->string('client_status')->nullable();
            $table->string('priority')->nullable();
            $table->string('source')->nullable();
            $table->string('referral')->nullable();
            $table->string('payment')->nullable();
            $table->string('notes_in_ot')->nullable();
            $table->string('labworks_supplier')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_trackers');
    }
};