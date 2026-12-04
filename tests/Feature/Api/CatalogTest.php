<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class CatalogTest extends SalesTestCase
{
    #[Test]
    public function lista_los_productos_por_nombre_de_a_treinta(): void
    {
        $response = $this->api('ALI-04')->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertJsonPath('meta', ['current_page' => 1, 'last_page' => 3, 'per_page' => 30, 'total' => 64])
            ->assertJsonCount(30, 'data');

        $items = $response->json('data');
        $sorted = $items;
        usort($sorted, fn ($a, $b) => (($b['available'] > 0) <=> ($a['available'] > 0))
            ?: strcmp(Product::fold($a['name']), Product::fold($b['name']))
            ?: strcmp($a['item_code'], $b['item_code']));
        $this->assertSame($sorted, $items);

        $this->api('ALI-04')->getJson('/api/v1/catalog?page=3')->assertJsonCount(4, 'data');
    }

    #[Test]
    public function el_buscador_pone_los_agotados_y_totalmente_reservados_al_final(): void
    {
        $products = ['8107-MESSI' => 'AA prueba stock', '8109-RONALDO' => 'ZZ prueba stock', '8924' => 'AB prueba stock'];
        foreach ($products as $code => $name) {
            $this->product((string) $code)->forceFill(['name' => $name])->save();
        }
        DB::table('inventory')->where('product_id', $this->product('8107-MESSI')->getKey())->update(['stock' => 0, 'reserved' => 0]);
        DB::table('inventory')->where('product_id', $this->product('8924')->getKey())->update(['stock' => 4, 'reserved' => 4]);
        $items = $this->api('ALI-04')->getJson('/api/v1/catalog?search=prueba+stock')->assertOk()->json('data');
        $this->assertSame(['8109-RONALDO', '8107-MESSI', '8924'], array_column($items, 'item_code'));
    }

    #[Test]
    public function un_producto_llega_con_precios_stock_y_sin_costo(): void
    {
        $this->product('8107-MESSI')->forceFill(['cost_bs' => 40])->save();

        $item = $this->api('ALI-04')->getJson('/api/v1/catalog?search=8107-MESSI')
            ->assertJsonCount(1, 'data')
            ->json('data.0');

        $this->assertSame([
            'id' => (string) $this->product('8107-MESSI')->getKey(),
            'item_code' => '8107-MESSI',
            'name' => 'Tomatodo Messi sin bombilla (boquilla normal)',
            'category' => 'Tomatodos',
            'price_unit' => '87.00',
            'price_wholesale' => '82.00',
            'wholesale_min_qty' => 24,
            'stock' => 48,
            'reserved' => 0,
            'available' => 48,
            'commission_pct' => null,
            'image_url' => null,
        ], $item);
    }

    #[Test]
    public function busca_sin_importar_mayusculas_ni_tildes(): void
    {
        $this->api('ALI-04')->getJson('/api/v1/catalog?search=DREAM+PEQUENO')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Tomatodo Dream pequeño');

        // Los comodines de SQL se buscan como texto.
        $this->api('ALI-04')->getJson('/api/v1/catalog?search=%25')->assertJsonCount(0, 'data');
    }

    #[Test]
    public function entrega_ids_decimales_y_resuelve_referencias_anteriores(): void
    {
        $product = $this->product('8107-MESSI');
        $legacyProduct = (string) Str::uuid();
        $legacyCategory = (string) Str::uuid();
        DB::table('legacy_internal_identifiers')->insert([
            ['relation_name' => 'products', 'legacy_uuid' => $legacyProduct, 'internal_id' => $product->getKey()],
            ['relation_name' => 'categories', 'legacy_uuid' => $legacyCategory, 'internal_id' => $product->category_id],
        ]);

        $this->api('ALI-04')->getJson("/api/v1/catalog/{$legacyProduct}")
            ->assertOk()->assertJsonPath('data.id', (string) $product->getKey());
        $this->api('ALI-04')->getJson("/api/v1/catalog?category={$legacyCategory}&search=8107-MESSI")
            ->assertOk()->assertJsonPath('data.0.id', (string) $product->getKey());
    }

    #[Test]
    public function las_categorias_dicen_cuantos_productos_tienen_y_filtran(): void
    {
        $categories = $this->api('ISA-03')->getJson('/api/v1/catalog/categories')->assertOk()->json('data');

        $this->assertSame(['Juguetes', 'Macetas', 'Tomatodos'], array_column($categories, 'name'));
        $this->assertSame(64, array_sum(array_column($categories, 'count')));

        $tomatodos = $categories[2];
        $this->api('ISA-03')->getJson("/api/v1/catalog?category={$tomatodos['id']}")
            ->assertJsonPath('meta.total', $tomatodos['count']);

        $this->api('ISA-03')->getJson('/api/v1/catalog?category=tomatodos')->assertUnprocessable();
    }

    #[Test]
    public function lo_desactivado_no_aparece(): void
    {
        $messi = $this->product('8107-MESSI');
        $messi->forceFill(['is_active' => false])->save();

        $this->api('ALI-04')->getJson('/api/v1/catalog?search=8107-MESSI')->assertJsonCount(0, 'data');
        $this->api('ALI-04')->getJson("/api/v1/catalog/{$messi->getKey()}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Ese producto ya no está en el catálogo.');
        $this->api('ALI-04')->getJson('/api/v1/catalog/no-es-un-id')->assertNotFound();
    }

    #[Test]
    public function el_detalle_agrega_la_descripcion_y_las_fotos(): void
    {
        $messi = $this->product('8107-MESSI');
        foreach ([[2, 'https://img.test/2.jpg'], [0, 'https://img.test/0.jpg']] as [$position, $url]) {
            \DB::table('product_images')->insert([
                'product_id' => $messi->getKey(), 'public_id' => $url, 'url' => $url, 'position' => $position,
            ]);
        }

        $this->api('ALI-04')->getJson("/api/v1/catalog/{$messi->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.images', ['https://img.test/0.jpg', 'https://img.test/2.jpg'])
            ->assertJsonPath('data.image_url', 'https://img.test/0.jpg');
    }

    #[Test]
    public function todo_el_equipo_ve_la_tasa_del_catalogo(): void
    {
        $this->product('8107-MESSI')->forceFill(['commission_pct' => 5])->save();

        foreach (['ALI-04', 'KIM-05', 'JIM-01', 'DIR-08', 'ISA-03', 'AIL-02', 'SIS-06', 'SIS-07'] as $code) {
            $this->api($code)->getJson('/api/v1/catalog?search=8107-MESSI')
                ->assertOk()
                ->assertJsonPath('data.0.commission_pct', '5.00');
        }
    }
}
