<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maternal_visit_suggestions', function (Blueprint $table) {
            $table->string('next_visit_interval')->nullable()->after('suggested_date');
        });
    }

    public function down(): void
    {
        Schema::table('maternal_visit_suggestions', function (Blueprint $table) {
            $table->dropColumn('next_visit_interval');
        });
    }
};
