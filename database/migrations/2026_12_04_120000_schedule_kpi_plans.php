<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_plans', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users', 'id_user');
            $table->foreignId('week_id')->nullable()->constrained('bonus_weeks', 'id_bonus_week');
            $table->string('label', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('minimum_pct', 5, 2)->default(80);
            $table->foreignId('created_by')->nullable()->constrained('users', 'id_user');
            $table->timestampsTz();
            $table->unique(['user_id', 'starts_on', 'ends_on']);
            $table->unique(['user_id', 'week_id']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE kpi_plans ADD CONSTRAINT kpi_plans_values_chk
                CHECK (ends_on >= starts_on AND minimum_pct > 0 AND minimum_pct <= 100);
            ALTER TABLE kpi_weekly_results ALTER COLUMN week_id DROP NOT NULL;
            ALTER TABLE kpi_weekly_results ADD COLUMN plan_id bigint REFERENCES kpi_plans(id);
            ALTER TABLE kpi_weekly_results ADD CONSTRAINT kpi_results_period_chk CHECK (week_id IS NOT NULL OR plan_id IS NOT NULL);
            CREATE INDEX kpi_results_plan ON kpi_weekly_results(plan_id);
            -- Cada programación conserva su propia definición; cambiar una futura no cambia el pasado.
            ALTER TABLE kpi_indicators DROP CONSTRAINT kpi_indicators_user_id_name_unique;
            INSERT INTO kpi_plans(user_id, week_id, label, starts_on, ends_on, minimum_pct, created_at, updated_at)
            SELECT DISTINCT i.user_id, w.id_bonus_week, w.label, w.starts_on, w.ends_on,
                coalesce(m.min_kpi_pct, 80), now(), now()
            FROM kpi_weekly_results r JOIN kpi_indicators i ON i.id_kpi_indicator = r.indicator_id
            JOIN bonus_weeks w ON w.id_bonus_week = r.week_id
            LEFT JOIN bonus_week_members m ON m.week_id = w.id_bonus_week AND m.user_id = i.user_id;
            UPDATE kpi_weekly_results r SET plan_id = p.id
            FROM kpi_indicators i, kpi_plans p
            WHERE i.id_kpi_indicator = r.indicator_id AND p.user_id = i.user_id AND p.week_id = r.week_id;
            CREATE TRIGGER kpi_plans_audit AFTER INSERT OR UPDATE OR DELETE ON kpi_plans
                FOR EACH ROW EXECUTE FUNCTION audit_row_change('id');
            SQL);
    }

    public function down(): void
    {
        if (DB::table('kpi_weekly_results')->whereNull('week_id')->exists()
            || DB::table('kpi_indicators')->select('user_id', 'name')->groupBy('user_id', 'name')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Hay KPI personalizados. Conserva esta migración para no perder su historial.');
        }

        DB::statement('ALTER TABLE kpi_weekly_results DROP COLUMN plan_id, ALTER COLUMN week_id SET NOT NULL');
        DB::statement('ALTER TABLE kpi_indicators ADD CONSTRAINT kpi_indicators_user_id_name_unique UNIQUE(user_id, name)');
        Schema::dropIfExists('kpi_plans');
    }
};
