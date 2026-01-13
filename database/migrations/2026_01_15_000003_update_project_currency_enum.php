<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE projects SET currency = 'CAD' WHERE currency IS NULL OR currency = ''");
        DB::statement("UPDATE projects SET currency = UPPER(currency) WHERE currency IS NOT NULL AND currency <> ''");

        DB::statement("ALTER TABLE projects MODIFY currency ENUM('CAD', 'USD') NOT NULL DEFAULT 'CAD'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE projects MODIFY currency VARCHAR(3) NOT NULL DEFAULT 'USD'");
    }
};
