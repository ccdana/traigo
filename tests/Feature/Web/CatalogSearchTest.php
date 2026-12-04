<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

class CatalogSearchTest extends WebTestCase
{
    private const FRAGMENT = ['X-Requested-With' => 'XMLHttpRequest'];

    private function rename(string $name, int $price = 87): string
    {
        $product = $this->product();
        DB::table('products')->where('id_product', $product->getKey())
            ->update(['name' => $name, 'price_unit_bs' => $price, 'price_wholesale_bs' => 5]);

        return $product->getKey();
    }

    #[Test]
    public function el_buscador_recorre_todo_el_catalogo_sin_tildes_ni_mayusculas(): void
    {
        $id = $this->rename('Muñeco Pingüino Único');

        $this->get('/?q=MUNECO+pinguino')
            ->assertOk()
            ->assertViewHas('total', 1)
            ->assertViewHas('gifts', fn ($gifts) => $gifts->pluck('id')->all() === [$id])
            ->assertSee('<mark>Muñeco</mark> <mark>Pingüino</mark> Único', false)
            ->assertSee('<b>1</b> producto para «MUNECO pinguino»', false);

        // También por código y por el nombre de la categoría.
        $this->get('/?q='.self::CODE)->assertViewHas('gifts', fn ($gifts) => $gifts->contains('id', $id));
        $this->get('/?q=tomatodos')->assertViewHas('gifts', fn ($gifts) => $gifts->isNotEmpty()
            && $gifts->every(fn ($gift) => $gift->categorySlug === 'tomatodos'));
    }

    #[Test]
    public function la_busqueda_se_combina_con_el_presupuesto(): void
    {
        $this->rename('Pieza Irrepetible', 120);

        $this->get('/?q=irrepetible&presupuesto=150')->assertViewHas('total', 1)
            ->assertSee('para «irrepetible» hasta Bs 150');
        $this->get('/?q=irrepetible&presupuesto=50')->assertViewHas('total', 0)
            ->assertSee('No encontramos «irrepetible»')
            ->assertSee('Mientras tanto, mira esto')
            ->assertViewHas('suggestions', fn ($suggestions) => $suggestions->count() === 4);
    }

    #[Test]
    public function se_ven_mas_productos_de_a_doce(): void
    {
        $this->get('/')->assertViewHas('gifts', fn ($gifts) => $gifts->count() === 12)
            ->assertSee('Ver más productos')->assertSee('mostrar=24', false);
        $this->get('/?mostrar=24')->assertViewHas('gifts', fn ($gifts) => $gifts->count() === 24);
        $this->get('/?mostrar=-5')->assertViewHas('gifts', fn ($gifts) => $gifts->count() === 12);
        $this->get('/?mostrar=999999')->assertOk()->assertViewHas('filters', fn ($filters) => $filters->shown === 240);
    }

    #[Test]
    public function un_texto_raro_no_rompe_ni_se_cuela_en_la_pagina(): void
    {
        $this->get('/?q[]=x')->assertOk()->assertViewHas('filters', fn ($filters) => $filters->search === '');
        // Los comodines de la base de datos se buscan como texto.
        $this->get('/?q=%25')->assertViewHas('total', 0);
        $this->get('/?q=_')->assertViewHas('total', 0);
        $this->get('/?q=%00%FF')->assertOk();
        $this->get('/?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    #[Test]
    public function el_buscador_pide_solo_los_resultados(): void
    {
        $this->get('/catalogo?q=maceta', self::FRAGMENT)
            ->assertOk()
            ->assertSee('Presupuesto')
            ->assertSee('para «maceta»')
            ->assertDontSee('<html', false)
            // Los filtros llevan a la portada y conservan lo escrito.
            ->assertSee('q=maceta&amp;presupuesto=50#regalos', false);

        // Abierta a mano, lleva a la portada.
        $this->get('/catalogo?q=maceta')->assertRedirect('/?q=maceta#regalos');
    }

    #[Test]
    public function la_portada_anuncia_el_precio_por_mayor_de_cada_categoria(): void
    {
        $this->rename('Tomatodo de oferta', 100);

        $this->get('/')
            ->assertSee('Ver precios por mayor')
            ->assertViewHas('wholesale', function ($categories) {
                $bottles = $categories->firstWhere('slug', 'tomatodos');

                return (float) $bottles->price_bs === 5.0 && $bottles->discount === 95
                    && $bottles->min_qty <= $bottles->max_qty;
            })
            ->assertSee('−95%');
    }

    #[Test]
    public function las_paginas_llevan_el_boton_de_modo_oscuro(): void
    {
        foreach (['/', '/categoria/macetas', '/por-mayor', '/ingresar'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-theme-toggle', false)->assertSee('traigo-theme', false);
        }

        $this->actingAs($this->member('DIR-08'), 'web')->get('/equipo/configuracion')
            ->assertOk()->assertSee('data-theme-toggle', false)->assertSee('data-upload', false);
    }
}
