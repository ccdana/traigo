<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSeeder extends Seeder
{
    /**
     * Los 64 productos del inventario del 04/12/2026, con su medida o capacidad
     * y el almacén donde están. El stock queda en 0 (lo carga InventorySeeder);
     * la comisión y el costo quedan por definir. (A382218, el dino en huevo, no
     * llegó: no tiene precio y no se incluye.)
     */
    public function run(): void
    {
        DB::transaction(function () {
            $categories = [];
            foreach (['Tomatodos' => 'tomatodos', 'Macetas' => 'macetas', 'Juguetes' => 'juguetes'] as $name => $slug) {
                $categories[$name] = DB::table('categories')->insertGetId(
                    ['name' => $name, 'slug' => $slug],
                    'id_category',
                );
            }

            foreach (require __DIR__.'/data/catalog.php' as $product) {
                $productId = DB::table('products')->insertGetId([
                    'item_code' => $product['item_code'],
                    'category_id' => $categories[$product['category']],
                    'name' => $product['name'],
                    'slug' => $product['slug'],
                    'description' => $product['description'],
                    'price_unit_bs' => $product['price_unit_bs'],
                    'price_wholesale_bs' => $product['price_wholesale_bs'],
                    'wholesale_min_qty' => $product['wholesale_min_qty'],
                ], 'id_product');

                DB::table('inventory')->insert(['product_id' => $productId]);
                DB::table('product_attributes')->insert([
                    'product_id' => $productId,
                    'name' => 'Almacén',
                    'value' => $product['warehouse'],
                ]);
            }
        });
    }
}
