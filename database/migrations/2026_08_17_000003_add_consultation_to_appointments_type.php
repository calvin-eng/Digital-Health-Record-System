<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 'consultation' is reserved for parent-initiated clinic visit requests and is
        // only ever set programmatically by the secretary approval flow, never picked
        // manually for a routine booking. The column stays required with no default.
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('type', ['antenatal', 'postnatal', 'vaccination', 'consultation'])
                ->nullable(false)
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('type', ['antenatal', 'postnatal', 'vaccination'])
                ->nullable(false)
                ->default(null)
                ->change();
        });
    }
};
