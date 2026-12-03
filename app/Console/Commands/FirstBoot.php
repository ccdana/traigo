<?php

namespace App\Console\Commands;

use Database\Seeders\LocalPinSeeder;
use Database\Seeders\LocalStockSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * La primera vez que se levanta un servidor (los contenedores lo ejecutan en
 * cada arranque): carga los datos reales de Traigo. Si ya hay cuentas, no hace
 * nada. Va en una transacción: un arranque cortado no deja datos a medias.
 */
class FirstBoot extends Command
{
    protected $signature = 'traigo:arranque
        {--prueba : Solo en desarrollo: además, PIN 1234 y stock de ejemplo}';

    protected $description = 'Carga los datos iniciales si la base está vacía';

    public function handle(): int
    {
        if (DB::table('users')->exists()) {
            $this->info('La base ya tiene datos: no se cambia nada.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            $this->callSilent('db:seed', ['--force' => true]);

            if ($this->option('prueba')) {
                // Estos seeders se niegan a correr en producción.
                $this->callSilent('db:seed', ['--class' => LocalPinSeeder::class, '--force' => true]);
                $this->callSilent('db:seed', ['--class' => LocalStockSeeder::class, '--force' => true]);
            }
        });

        $this->info('Datos iniciales cargados.');

        return self::SUCCESS;
    }
}
