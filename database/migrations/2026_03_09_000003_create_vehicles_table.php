<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('epc_tag', 100)->unique();
            $table->string('plate_number', 20)->unique();
            $table->string('vehicle_name', 150)->nullable();
            $table->enum('vehicle_type', ['Car', 'Truck', 'Motorcycle', 'Van', 'Bus', 'Other'])->default('Car');
            $table->timestamps();

            $table->index('plate_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};