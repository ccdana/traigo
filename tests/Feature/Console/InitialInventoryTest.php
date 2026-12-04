<?php

namespace Tests\Feature\Console;

use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** La carga inicial deja el inventario del 04/12/2026, todavía sin ventas. */
class InitialInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function carga_lo_que_llego_menos_lo_danado_sin_descontar_ventas(): void
    {
        $this->assertSame(64, DB::table('products')->count());
        $this->assertFalse(DB::table('products')->where('item_code', 'A382218')->exists());
        // 3716 según lista − 18 faltantes − 35 dañados.
        $this->assertSame(3663, (int) DB::table('inventory')->sum('stock'));
        $this->assertSame(0, (int) DB::table('inventory')->sum('reserved'));
        $this->assertSame(0, DB::table('orders')->count());
        // El Excel anota 5 vendidas de este código: las registrará la app.
        $this->assertSame(120, $this->stock('8849'));

        $this->assertSame(6, $this->stock('JX6616SX'));
        $this->assertSame([['initial', 30], ['adjustment_out', -24]], $this->movements('JX6616SX'));
        $this->assertSame(15, $this->stock('JX6616PD'));
        $this->assertSame([['initial', 26], ['adjustment_out', -11]], $this->movements('JX6616PD'));
        $this->assertSame([['initial', 82]], $this->movements('FSYB-1311W'));
    }

    #[Test]
    public function no_carga_dos_veces_el_mismo_producto(): void
    {
        $this->seed(InventorySeeder::class);

        $this->assertSame(3663, (int) DB::table('inventory')->sum('stock'));
        // Uno de entrada por producto y la baja de los dos con dañados.
        $this->assertSame(66, DB::table('stock_movements')->count());
    }

    private function stock(string $code): int
    {
        return (int) DB::table('inventory')->where('product_id', $this->productId($code))->value('stock');
    }

    /** @return list<array{string, int}> */
    private function movements(string $code): array
    {
        return DB::table('stock_movements')->where('product_id', $this->productId($code))
            ->orderBy('id_stock_movement')->get()
            ->map(fn (object $movement) => [$movement->type, $movement->quantity])
            ->all();
    }

    private function productId(string $code): int
    {
        return DB::table('products')->where('item_code', $code)->value('id_product');
    }
}
