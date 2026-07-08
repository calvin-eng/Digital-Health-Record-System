<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // linked parent account
            $table->string('reg_number')->unique();        // e.g. RCH-2025-0001
            $table->string('name');
            $table->date('dob');
            $table->enum('gender', ['female', 'male']);
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('next_of_kin')->nullable();
            $table->string('next_of_kin_phone', 20)->nullable();
            $table->text('medical_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};