<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'arrived', 'completed', 'cancelled'])
                ->default('pending')
                ->change();
        });

        Schema::table('appointment_change_requests', function (Blueprint $table) {
            $table->time('requested_time')->nullable()->after('requested_date');
            $table->text('secretary_comment')->nullable()->after('reviewed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reclassify the additive state before restoring the old enum definition.
        DB::table('appointments')->where('status', 'arrived')->update(['status' => 'confirmed']);

        Schema::table('appointment_change_requests', function (Blueprint $table) {
            $table->dropColumn(['requested_time', 'secretary_comment']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])
                ->default('pending')
                ->change();
        });
    }
};
