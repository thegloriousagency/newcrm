<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')
            ->whereNotNull('notes')
            ->where('notes', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($projects) {
                $now = now();
                $rows = [];

                foreach ($projects as $project) {
                    $rows[] = [
                        'project_id' => $project->id,
                        'user_id' => $project->created_by,
                        'body' => "Imported legacy notes:\n\n".$project->notes,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows) {
                    DB::table('project_notes')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        DB::table('project_notes')
            ->where('body', 'like', 'Imported legacy notes:%')
            ->delete();
    }
};
