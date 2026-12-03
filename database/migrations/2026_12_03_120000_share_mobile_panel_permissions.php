<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeRole('weekly_closing_ready_to_pay', "role = 'management'", "role IN ('control', 'management')");
        $this->changeRole('validate_manual_close', "role = 'control'", "role IN ('control', 'management')");
    }

    public function down(): void
    {
        $this->changeRole('weekly_closing_ready_to_pay', "role IN ('control', 'management')", "role = 'management'");
        $this->changeRole('validate_manual_close', "role IN ('control', 'management')", "role = 'control'");
    }

    private function changeRole(string $function, string $before, string $after): void
    {
        // Se conserva el resto de las comprobaciones de las funciones vigentes.
        $definition = DB::scalar('SELECT pg_get_functiondef(?::regprocedure)', ["{$function}()"]);
        $definition = str_replace($before, $after, $definition, $replacements);
        if ($replacements !== 1) {
            throw new RuntimeException("No se encontró la comprobación de rol esperada en {$function}.");
        }

        DB::unprepared($definition);
    }
};
