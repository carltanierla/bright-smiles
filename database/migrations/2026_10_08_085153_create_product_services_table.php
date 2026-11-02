<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Insert existing values into the database
        $services = [
            ['name' => '831X2U/L braces'],
            ['name' => '825x2U/L AA Aligners'],
            ['name' => '825x2U/L Invis Aligners'],
            ['name' => '825x2 U/L Spark Aligners'],
            ['name' => '841 Maxilary expansion Rme'],
            ['name' => 'Trutain Retainer'],
            ['name' => 'Bonded Retainer'],
            ['name' => 'Fixed Transpalatal Arch'],
            ['name' => '825x2AA +Carrier type'],
            ['name' => '831X2U/L +Carrier type'],
            ['name' => "829- Partial Braces '2x4'"],
            ['name' => 'U/Rme'],
            ['name' => 'L/ Rme'],
            ['name' => 'IPE'],
            ['name' => 'Nance appliance'],
            ['name' => '831X2 braces and RME'],
            ['name' => 'U//LRME'],
            ['name' => '811 Anterior bite plane'],
            ['name' => 'Carrier+ lower retainer'],
            ['name' => 'Combined Treatment'],
            ['name' => 'Status'], 
            ['name' => 'Low'],    
            ['name' => 'Medium'], 
        ];

        DB::table('product_services')->insert($services);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_services');
    }
};