<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\Store\CatalogResults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Solo los resultados del catálogo, para el buscador de la portada. */
class CatalogController extends Controller
{
    public function __invoke(Request $request, CatalogResults $results): Response|RedirectResponse
    {
        // Abierta a mano en el navegador, lleva a la portada con los mismos filtros.
        if (! $request->ajax()) {
            return redirect(route('store.home', $request->query()).'#regalos');
        }

        return response()
            ->view('store.partials.catalog-results', $results->data($request))
            ->header('X-Robots-Tag', 'noindex')
            ->header('Vary', 'X-Requested-With');
    }
}
