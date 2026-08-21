<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedTinyInteger('visit_sequence')->nullable()->after('type');
        });

        Schema::table('maternal_visit_suggestions', function (Blueprint $table) {
            $table->unsignedTinyInteger('visit_sequence')->nullable()->after('next_visit_interval');
            $table->foreignId('source_appointment_id')->nullable()->after('visit_sequence')
                ->constrained('appointments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maternal_visit_suggestions', function (Blueprint $table) {
            $table->dropForeign(['source_appointment_id']);
            $table->dropColumn(['visit_sequence', 'source_appointment_id']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('visit_sequence');
        });
    }
};
