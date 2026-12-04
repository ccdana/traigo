<?php

namespace App\Services\Control;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Services\Team\MemberKpi;
use App\Services\Team\WeekLock;
use Illuminate\Support\Facades\DB;

final class KpiPlans
{
    public static function view(object $plan): array
    {
        $rows = DB::table('kpi_weekly_results as r')
            ->join('kpi_indicators as i', 'i.id_kpi_indicator', '=', 'r.indicator_id')
            ->where('r.plan_id', $plan->id)->orderBy('i.sort_order')
            ->get(['r.id_kpi_weekly_result as id', 'i.name', 'i.how_verified', 'i.unit', 'r.target', 'r.actual', 'r.weight_pct']);
        $score = round($rows->sum(fn ($r) => (float) $r->weight_pct * min((float) ($r->actual ?? 0) / (float) $r->target, 1)), 6);

        return [
            'id' => (string) $plan->id,
            'member_id' => (string) $plan->user_id,
            'member_name' => DB::table('users')->where('id_user', $plan->user_id)->value('name'),
            'week_id' => $plan->week_id === null ? null : (string) $plan->week_id,
            'label' => $plan->label, 'starts_on' => $plan->starts_on, 'ends_on' => $plan->ends_on,
            'minimum_percent' => $plan->minimum_pct,
            'editable' => $plan->starts_on > today()->toDateString(),
            'started' => $plan->starts_on <= today()->toDateString(),
            'accepts_evidence' => $plan->starts_on <= today()->toDateString()
                && ($plan->week_id === null || MemberKpi::acceptsEvidence((string) $plan->user_id, (string) $plan->week_id)),
            'score_percent' => $score,
            'complete' => $rows->isNotEmpty() && $rows->every(fn ($r) => $r->actual !== null),
            'indicators' => MemberKpi::withEvidence($rows)->values(),
        ];
    }

    public function save(User $actor, array $data, ?string $id = null): array
    {
        return DB::transaction(function () use ($actor, $data, $id) {
            // Serializa la programación de una persona y evita duplicados entre ambos administradores.
            $member = DB::table('users')->where('id_user', $data['member_id'])->lockForUpdate()->first();
            if (! $member || ! $member->is_active) {
                throw ApiException::invalid('Elige una persona activa del equipo.');
            }
            $plan = $id === null ? null : DB::table('kpi_plans')->where('id', $id)->lockForUpdate()->first();
            if ($id !== null && $plan === null) {
                throw ApiException::notFound('No encontramos esa programación.');
            }
            if ($plan !== null && $plan->starts_on <= today()->toDateString()) {
                throw ApiException::conflict('period_started', 'El período ya empezó. Sus KPI no se pueden modificar.');
            }
            if ($plan !== null && (string) $plan->user_id !== (string) $data['member_id']) {
                throw ApiException::invalid('Para otra persona, crea una programación nueva.');
            }
            if ($data['starts_on'] <= today()->toDateString()) {
                throw ApiException::invalid('La fecha de inicio debe ser posterior a hoy.');
            }
            $duplicate = DB::table('kpi_plans')->where('user_id', $data['member_id'])
                ->where('starts_on', $data['starts_on'])->where('ends_on', $data['ends_on'])
                ->when($id !== null, fn ($q) => $q->where('id', '<>', $id))->exists();
            if ($duplicate) {
                throw ApiException::conflict('period_exists', 'Esa persona ya tiene KPI para estas fechas. Edita su programación.');
            }
            $week = DB::table('bonus_weeks')->where('starts_on', $data['starts_on'])->where('ends_on', $data['ends_on'])->first();
            if ($week !== null) {
                WeekLock::ensureOpen((string) $week->id_bonus_week);
            }
            if ($plan?->week_id !== null) {
                WeekLock::ensureOpen((string) $plan->week_id);
            }
            $values = [
                'user_id' => $data['member_id'], 'week_id' => $week?->id_bonus_week,
                'label' => $data['label'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'],
                'minimum_pct' => $data['minimum_percent'], 'updated_at' => now(),
            ];
            if ($plan === null) {
                $id = (string) DB::table('kpi_plans')->insertGetId($values + ['created_by' => $actor->getKey(), 'created_at' => now()]);
            } else {
                $results = DB::table('kpi_weekly_results')->where('plan_id', $id);
                if ((clone $results)->whereNotNull('actual')->exists()
                    || DB::table('kpi_evidence')->whereIn('kpi_weekly_result_id', (clone $results)->select('id_kpi_weekly_result'))->exists()) {
                    throw ApiException::conflict('period_has_results', 'Este período ya tiene resultados o evidencias.');
                }
                $results->delete();
                DB::table('kpi_plans')->where('id', $id)->update($values);
            }
            foreach ($data['indicators'] as $position => $indicator) {
                $indicatorId = DB::table('kpi_indicators')->insertGetId([
                    'user_id' => $data['member_id'], 'name' => $indicator['name'],
                    'how_verified' => $indicator['how_verified'], 'unit' => $indicator['unit'],
                    'base_target' => $indicator['target'], 'weight_pct' => $indicator['weight_percent'],
                    'sort_order' => $position, 'is_active' => false,
                ], 'id_kpi_indicator');
                DB::table('kpi_weekly_results')->insert([
                    'plan_id' => $id, 'week_id' => $week?->id_bonus_week, 'indicator_id' => $indicatorId,
                    'target' => $indicator['target'], 'weight_pct' => $indicator['weight_percent'],
                ]);
            }
            if ($week !== null) {
                DB::table('bonus_week_members')->where('week_id', $week->id_bonus_week)
                    ->where('user_id', $data['member_id'])->update(['min_kpi_pct' => $data['minimum_percent']]);
            }

            return self::view(DB::table('kpi_plans')->where('id', $id)->first());
        });
    }

    public static function ensureStarted(int|string $id): object
    {
        $plan = DB::table('kpi_plans')->where('id', $id)->first() ?? throw ApiException::notFound();
        if ($plan->starts_on > today()->toDateString()) {
            throw ApiException::invalid('Ese período todavía no empieza.');
        }

        return $plan;
    }
}
