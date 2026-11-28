<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE INDEX payments_cash_opening ON payments (coalesce(received_at, submitted_at))
            WHERE received_at IS NOT NULL OR method = 'cash'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX payments_cash_opening');
    }
};
