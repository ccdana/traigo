<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX attendance_daily_marks');
        DB::statement("CREATE INDEX attendance_accepted_history ON attendance_attempts
            (actor_id, received_at DESC, id_attempt DESC) WHERE outcome = 'accepted'");
    }

    public function down(): void
    {
        DB::statement("CREATE UNIQUE INDEX attendance_daily_marks ON attendance_attempts
            (actor_id, business_date, kind) WHERE assignment_id IS NULL AND outcome = 'accepted'");
        DB::statement('DROP INDEX attendance_accepted_history');
    }
};
