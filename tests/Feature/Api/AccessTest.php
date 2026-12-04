<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

/** Los accesos del equipo y el estado de los respaldos. */
class AccessTest extends ControlTestCase
{
    #[Test]
    public function jime_ve_las_cuentas_del_equipo(): void
    {
        $this->control('members')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0', [
                'id' => (string) $this->member('AIL-02')->getKey(), 'code' => 'AIL-02', 'name' => 'Ailén',
                'title' => 'Contenido y lives',
            ]);
        $this->control('members', 'DIR-08')->assertOk()->assertJsonCount(6, 'data');
    }

    #[Test]
    public function cada_persona_cambia_su_pin_y_conserva_solo_su_sesion_actual(): void
    {
        $member = $this->member('KIM-05');
        $token = $this->tokenFor('KIM-05');
        $otherDevice = $this->tokenFor('KIM-05');
        $otherMember = $this->tokenFor('ALI-04');
        $path = '/api/v1/me/pin';

        $this->as(null)->postJson($path, ['current_pin' => '1234', 'new_pin' => '4821'])
            ->assertUnauthorized();
        $this->as($token)->postJson($path, ['current_pin' => '0000', 'new_pin' => '4821'])
            ->assertUnprocessable()->assertJsonPath('code', 'incorrect_current_pin');
        $this->as($token)->postJson($path, ['current_pin' => '1234', 'new_pin' => '12a4'])
            ->assertUnprocessable()->assertJsonValidationErrors('new_pin');
        $this->as($token)->postJson($path, ['current_pin' => '1234', 'new_pin' => '1234'])
            ->assertUnprocessable()->assertJsonValidationErrors('new_pin');
        $this->as($token)->postJson($path, ['current_pin' => '1234', 'new_pin' => '4821'])
            ->assertNoContent();

        $this->as($token)->getJson('/api/v1/me')->assertOk();
        $this->as($otherDevice)->getJson('/api/v1/me')->assertUnauthorized();
        $this->as($otherMember)->getJson('/api/v1/me')->assertOk();
        $this->as(null);
        $this->login('KIM-05')->assertUnauthorized();
        $this->login('KIM-05', '4821')->assertOk();

        $audit = DB::table('audit_logs')->where('action', 'pin_changed')->get();
        $this->assertCount(1, $audit);
        $this->assertEquals($member->getKey(), $audit->sole()->actor_id);
        $this->assertNull($audit->sole()->new_values);
        $this->control('audit')->assertJsonPath('data.0.description', 'Cambió su PIN');
    }

    #[Test]
    public function un_celular_perdido_se_cierra_sin_cambiar_el_pin(): void
    {
        $token = $this->tokenFor('ALI-04');

        $this->act('members/'.$this->member('ALI-04')->getKey().'/revoke-sessions')->assertNoContent();

        $this->as($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->login('ALI-04')->assertOk();
        $this->control('audit')->assertJsonPath('data.0.description', 'Cerró las sesiones de Alison');
    }

    #[Test]
    public function jimena_y_miguel_cambian_su_pin_y_no_pueden_cambiar_el_de_otro(): void
    {
        foreach (['JIM-01', 'DIR-08'] as $code) {
            $this->as($this->tokenFor($code))
                ->postJson('/api/v1/me/pin', ['current_pin' => '1234', 'new_pin' => '4821'])
                ->assertNoContent();
            $this->act('members/'.$this->member('KIM-05')->getKey().'/pin', ['pin' => '4821'], $code)
                ->assertNotFound();
            $this->act('members/'.$this->member($code)->getKey().'/revoke-sessions')->assertNotFound();
        }

        $this->as(null)->login('KIM-05')->assertOk();
    }

    #[Test]
    public function el_servidor_anota_los_respaldos_con_su_comando(): void
    {
        $this->control('system-status')
            ->assertOk()
            ->assertJsonPath('data', ['last_backup_at' => null, 'restore_tested_at' => null]);

        $this->artisan('traigo:respaldo')->assertSuccessful();
        $this->artisan('traigo:respaldo restauracion --fecha="2026-11-29 16:00"')->assertSuccessful();
        $this->artisan('traigo:respaldo otra')->assertFailed();
        $this->artisan('traigo:respaldo hecho --fecha=ayer')->assertFailed();
        $this->artisan('traigo:respaldo hecho --fecha="2027-01-01 00:00"')->assertFailed();

        $this->control('system-status')->assertJsonPath('data', [
            'last_backup_at' => '2026-12-03T12:00:00-04:00',
            'restore_tested_at' => '2026-11-29T16:00:00-04:00',
        ]);
        $this->travel(1)->days();
        $this->artisan('traigo:respaldo')->assertSuccessful();
        $this->control('system-status')->assertJsonPath('data.last_backup_at', '2026-12-04T12:00:00-04:00');
        // Los respaldos no llenan el historial.
        $this->control('audit')->assertJsonPath('meta.total', 0);
        $this->control('system-status', 'DIR-08')->assertOk();
    }
}
