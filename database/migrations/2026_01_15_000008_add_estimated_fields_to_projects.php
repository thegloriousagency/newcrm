<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('estimated_hours', 10, 2)->nullable()->after('actual_cost');
            $table->decimal('hourly_rate', 10, 2)->nullable()->after('estimated_hours');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['estimated_hours', 'hourly_rate']);
        });
    }
};
