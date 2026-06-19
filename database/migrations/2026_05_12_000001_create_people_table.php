<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('epc_tag', 100)->unique();
            $table->string('employee_no', 50)->nullable()->unique();
            $table->string('full_name', 150);
            $table->string('department', 100)->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
