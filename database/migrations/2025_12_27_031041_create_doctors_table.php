<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('full_name');
            $table->string('phone_number')->nullable();
            $table->enum('specialization', ['Cardiology', 'Dermatology', 'Pediatrics', 'Orthopedics', 'General']);
            $table->string('qualification')->nullable();
            $table->integer('experience')->default(0);
            $table->decimal('consultation_fee', 8, 2);
            $table->decimal('rating', 3, 2)->default(0.0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
