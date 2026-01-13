<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            "ALTER TABLE projects MODIFY status ENUM(
                'planning',
                'active',
                'on_hold',
                'completed',
                'cancelled',
                'not_started',
                'awaiting_kickoff',
                'in_progress',
                'in_review'
            ) NOT NULL DEFAULT 'planning'"
        );

        DB::statement("UPDATE projects SET status = 'in_progress' WHERE status = 'active'");
        DB::statement("UPDATE projects SET status = 'in_review' WHERE status = 'on_hold'");

        DB::statement(
            "ALTER TABLE projects MODIFY status ENUM(
                'not_started',
                'planning',
                'awaiting_kickoff',
                'in_progress',
                'in_review',
                'completed',
                'cancelled'
            ) NOT NULL DEFAULT 'not_started'"
        );
    }

    public function down(): void
    {
        DB::statement(
            "ALTER TABLE projects MODIFY status ENUM(
                'planning',
                'active',
                'on_hold',
                'completed',
                'cancelled',
                'not_started',
                'awaiting_kickoff',
                'in_progress',
                'in_review'
            ) NOT NULL DEFAULT 'planning'"
        );

        DB::statement("UPDATE projects SET status = 'planning' WHERE status = 'not_started'");
        DB::statement("UPDATE projects SET status = 'planning' WHERE status = 'awaiting_kickoff'");
        DB::statement("UPDATE projects SET status = 'active' WHERE status = 'in_progress'");
        DB::statement("UPDATE projects SET status = 'on_hold' WHERE status = 'in_review'");

        DB::statement(
            "ALTER TABLE projects MODIFY status ENUM(
                'planning',
                'active',
                'on_hold',
                'completed',
                'cancelled'
            ) NOT NULL DEFAULT 'planning'"
        );
    }
};
