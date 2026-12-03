<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class FirstBootTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_los_datos_reales_solo_la_primera_vez(): void
    {
        $this->artisan('traigo:arranque')->assertSuccessful();

        $users = DB::table('users')->count();
        $this->assertGreaterThan(0, $users);
        $this->assertGreaterThan(0, DB::table('products')->count());
        $this->assertSame(0, DB::table('users')->whereNotNull('pin_hash')->count());

        $this->artisan('traigo:arranque')
            ->expectsOutput('La base ya tiene datos: no se cambia nada.')
            ->assertSuccessful();
        $this->assertSame($users, DB::table('users')->count());
    }

    public function test_en_desarrollo_deja_el_pin_de_prueba_y_stock(): void
    {
        $this->artisan('traigo:arranque', ['--prueba' => true])->assertSuccessful();

        $pin = DB::table('users')->where('code', 'ALI-04')->value('pin_hash');
        $this->assertTrue(Hash::check('1234', $pin));
        $this->assertGreaterThan(0, DB::table('inventory')->sum('stock'));
    }

    public function test_los_datos_de_prueba_no_entran_en_produccion(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->artisan('traigo:arranque', ['--prueba' => true])->run();
            $this->fail('Debió negarse.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('local', $e->getMessage());
        }

        // Nada quedó a medias.
        $this->assertSame(0, DB::table('users')->count());
    }
}
