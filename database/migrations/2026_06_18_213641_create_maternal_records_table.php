<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('maternal_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rch_user_id')->constrained('users'); // the RCH staff who recorded
            $table->date('visit_date');
            $table->integer('gestation_weeks')->nullable();
            $table->float('weight_kg')->nullable();
            $table->string('blood_pressure')->nullable();   // e.g. "120/80"
            $table->string('hemoglobin')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();
            $table->text('notes')->nullable();
            $table->enum('visit_type', ['antenatal', 'postnatal', 'general'])->default('antenatal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maternal_records');
    }
};