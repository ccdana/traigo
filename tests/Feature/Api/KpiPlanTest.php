<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class KpiPlanTest extends CampaignTestCase
{
    private const URL = '/api/v1/control/kpi-plans';

    #[Test]
    public function la_migracion_incorpora_los_kpi_existentes_sin_cambiar_sus_resultados(): void
    {
        $migration = require database_path('migrations/2026_12_04_120000_schedule_kpi_plans.php');
        $migration->down();
        $before = DB::table('kpi_weekly_results')->orderBy('id_kpi_weekly_result')->get();
        $migration->up();
        $after = DB::table('kpi_weekly_results')->orderBy('id_kpi_weekly_result')
            ->get(array_keys((array) $before->first()));

        $this->assertEquals($before, $after);
        $this->assertSame(42, DB::table('kpi_plans')->count());
        $this->assertFalse(DB::table('kpi_weekly_results')->whereNull('plan_id')->exists());
    }

    private function plan(array $with = []): array
    {
        return array_replace([
            'member_id' => (string) $this->member('ALI-04')->getKey(),
            'label' => 'Prospección de enero', 'starts_on' => '2027-01-18', 'ends_on' => '2027-01-22',
            'minimum_percent' => '85.50',
            'indicators' => [
                ['name' => 'Contactos', 'how_verified' => 'Registro de contactos', 'unit' => 'count', 'target' => 12, 'weight_percent' => 60],
                ['name' => 'Calidad', 'how_verified' => 'Revisión de la ficha', 'unit' => 'percent', 'target' => 95, 'weight_percent' => 40],
            ],
        ], $with);
    }

    #[Test]
    public function jimena_y_miguel_programan_y_editan_antes_del_inicio(): void
    {
        $plan = $this->api('JIM-01')->postJson(self::URL, $this->plan())->assertCreated()->json('data');
        $this->assertTrue($plan['editable']);
        $this->assertNull($plan['week_id']);
        $this->assertSame('0.60', $plan['indicators'][0]['weight']);
        $this->api('DIR-08')->putJson(self::URL.'/'.$plan['id'], $this->plan(['label' => 'Enero actualizado']))
            ->assertOk()->assertJsonPath('data.label', 'Enero actualizado');
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'kpi_plans', 'entity_id' => $plan['id'], 'actor_id' => $this->member('DIR-08')->getKey()]);
        $this->api('ALI-04')->getJson('/api/v1/me/kpi-plans')->assertOk()->assertJsonFragment(['label' => 'Enero actualizado']);
        $this->api('KIM-05')->getJson('/api/v1/me/kpi-plans')->assertOk()->assertJsonMissing(['label' => 'Enero actualizado']);
    }

    #[Test]
    public function no_se_programa_para_hoy_ni_se_cambia_un_periodo_iniciado(): void
    {
        $this->api('JIM-01')->postJson(self::URL, $this->plan(['starts_on' => today()->toDateString()]))->assertUnprocessable();
        $id = $this->api('JIM-01')->postJson(self::URL, $this->plan())->json('data.id');
        $this->travelTo('2027-01-18 00:00:00');
        $this->api('DIR-08')->putJson(self::URL.'/'.$id, $this->plan(['starts_on' => '2027-02-01', 'ends_on' => '2027-02-05']))
            ->assertConflict()->assertJsonPath('code', 'period_started');
        $this->assertDatabaseHas('kpi_plans', ['id' => $id, 'starts_on' => '2027-01-18']);
    }

    #[Test]
    public function pesos_metas_fechas_y_responsables_se_validan(): void
    {
        $data = $this->plan();
        $data['indicators'][0]['weight_percent'] = 50;
        $this->api('JIM-01')->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('indicators');
        $data = $this->plan();
        $data['indicators'][1]['target'] = 101;
        $this->api('DIR-08')->postJson(self::URL, $data)->assertUnprocessable()->assertJsonValidationErrors('indicators.1.target');
        $this->api('DIR-08')->postJson(self::URL, $this->plan(['ends_on' => '2027-01-17']))->assertUnprocessable();
        $this->api('DIR-08')->postJson(self::URL, $this->plan(['member_id' => $this->member('DIR-08')->getKey()]))->assertUnprocessable();
        $this->api('JIM-01')->postJson(self::URL, $this->plan())->assertCreated();
        $this->api('DIR-08')->postJson(self::URL, $this->plan())->assertConflict()->assertJsonPath('code', 'period_exists');
    }

    #[Test]
    public function solo_los_dos_roles_administrativos_pueden_programar(): void
    {
        foreach (['ALI-04', 'AIL-02', 'SIS-06', 'ISA-03'] as $code) {
            $this->api($code)->getJson(self::URL)->assertForbidden();
            $this->api($code)->postJson(self::URL, $this->plan())->assertForbidden();
            $this->api($code)->putJson(self::URL.'/1', $this->plan())->assertForbidden();
        }
    }

    #[Test]
    public function editar_una_semana_futura_actualiza_su_bono_y_preserva_las_demas(): void
    {
        $user = $this->member('ALI-04')->getKey();
        $plan = DB::table('kpi_plans')->where('user_id', $user)->where('starts_on', '2026-12-07')->first();
        $past = DB::table('kpi_weekly_results')->where('week_id', $this->week(1)->getKey())->orderBy('id_kpi_weekly_result')->get();
        $data = $this->plan(['starts_on' => '2026-12-07', 'ends_on' => '2026-12-13']);
        $this->api('DIR-08')->putJson(self::URL.'/'.$plan->id, $data)->assertOk()->assertJsonCount(2, 'data.indicators');
        $this->assertEquals($past, DB::table('kpi_weekly_results')->where('week_id', $this->week(1)->getKey())->orderBy('id_kpi_weekly_result')->get());
        $this->assertDatabaseHas('bonus_week_members', ['week_id' => $plan->week_id, 'user_id' => $user, 'min_kpi_pct' => 85.5]);
        $this->assertSame(2, DB::table('v_kpi_member_week')->where('week_id', $plan->week_id)->where('user_id', $user)->value('indicators_total'));
    }

    #[Test]
    public function un_rango_personalizado_acepta_evidencia_y_revision_cuando_empieza(): void
    {
        $plan = $this->api('JIM-01')->postJson(self::URL, $this->plan())->assertCreated()->json('data');
        $result = $plan['indicators'][0]['id'];
        $url = "/api/v1/me/kpi-results/{$result}/evidence";
        $this->api('ALI-04')->postJson($url, ['kind' => 'link', 'url' => 'https://example.test/contactos'], ['Idempotency-Key' => (string) Str::uuid()])->assertUnprocessable();
        $this->travelTo('2027-01-18 09:00:00');
        $this->api('ALI-04')->postJson($url, ['kind' => 'link', 'url' => 'https://example.test/contactos'], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();
        $this->api('DIR-08')->getJson("/api/v1/control/kpi-results/{$result}")->assertOk()->assertJsonPath('data.week_label', 'Prospección de enero');
        $this->api('DIR-08')->postJson("/api/v1/control/kpi-results/{$result}/validate", ['actual' => 6])->assertOk();
        $this->api('ALI-04')->getJson('/api/v1/me/kpi-plans')->assertJsonFragment(['score_percent' => 30]);
        $this->assertDatabaseHas('kpi_weekly_results', ['id_kpi_weekly_result' => $result, 'week_id' => null, 'actual' => 6]);
    }

    #[Test]
    public function normaliza_los_indicadores_antes_de_validar_y_generar_resultados(): void
    {
        $data = $this->plan();
        $data['indicators'][0]['name'] = '  Contactos  ';
        $data['indicators'][0]['how_verified'] = '  Registro de contactos  ';
        $response = $this->api('JIM-01')->postJson(self::URL, $data)->assertCreated();
        $response->assertJsonPath('data.indicators.0.name', 'Contactos');
        $response->assertJsonPath('data.indicators.0.how_verified', 'Registro de contactos');
        $data['starts_on'] = '2027-02-01';
        $data['ends_on'] = '2027-02-05';
        $data['indicators'][1]['name'] = 'contactos';
        $this->api('JIM-01')->postJson(self::URL, $data)->assertUnprocessable();
        $this->assertSame(1, DB::table('kpi_plans')->where('starts_on', '2027-01-18')->count());
        $this->assertFalse(DB::table('kpi_plans')->where('starts_on', '2027-02-01')->exists());
    }

    #[Test]
    public function no_genera_kpi_para_una_cuenta_desactivada(): void
    {
        $this->member('ALI-04')->update(['is_active' => false]);
        $this->api('JIM-01')->postJson(self::URL, $this->plan())->assertUnprocessable();
        $this->assertFalse(DB::table('kpi_plans')->where('starts_on', '2027-01-18')->exists());
    }
}
