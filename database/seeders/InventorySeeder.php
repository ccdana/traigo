<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventorySeeder extends Seeder
{
    private const CUTOFF = '04/12/2026';

    /**
     * El stock de apertura según el inventario del 04/12/2026. En el kardex
     * entra lo que llegó (según lista menos faltantes) y, aparte, sale lo
     * dañado: cuando se repare vuelve con un ajuste de entrada.
     *
     * Las ventas del Excel NO se descuentan: se registran desde la app, para que
     * queden a nombre de quien vendió. Un producto que ya tiene movimientos no
     * se vuelve a cargar.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $products = DB::table('products')->pluck('id_product', 'item_code');

            foreach (require __DIR__.'/data/catalog.php' as $row) {
                $productId = $products[$row['item_code']]
                    ?? throw new RuntimeException("Falta el producto {$row['item_code']}: corre antes CatalogSeeder.");

                if (DB::table('stock_movements')->where('product_id', $productId)->exists()) {
                    continue;
                }

                $received = $row['listed'] - $row['missing'];
                $note = 'Inventario inicial al '.self::CUTOFF;
                if ($row['missing'] > 0) {
                    $note .= ": {$row['listed']} según lista, {$row['missing']} faltantes";
                }
                $this->move($productId, 'initial', $received, $note);

                if ($row['damaged'] > 0) {
                    $this->move($productId, 'adjustment_out', -$row['damaged'], 'Dañados al '.self::CUTOFF
                        .": {$row['damage_detail']}. Si se reparan, ingresan con un ajuste de entrada.");
                }

                DB::table('inventory')->where('product_id', $productId)->update([
                    'stock' => $received - $row['damaged'],
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function move(int $productId, string $type, int $quantity, string $note): void
    {
        DB::table('stock_movements')->insert([
            'product_id' => $productId,
            'type' => $type,
            'quantity' => $quantity,
            'source' => 'system',
            'note' => $note,
        ]);
    }
}
