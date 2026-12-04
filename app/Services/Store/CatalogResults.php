<?php

namespace App\Services\Store;

use Illuminate\Http\Request;

/**
 * Lo que necesita la vista de «¿Qué regalo?». La portada la pinta completa y
 * el buscador la vuelve a pedir sola mientras se escribe.
 */
final class CatalogResults
{
    private const SUGGESTIONS = 4;

    public function __construct(private readonly StoreCatalog $catalog) {}

    /** @return array<string, mixed> */
    public function data(Request $request): array
    {
        $audiences = $this->catalog->giftAudiences();
        $filters = GiftFilters::from($request, $audiences);
        $gifts = $this->catalog->gifts($filters);
        // Si no llegó a llenar el tramo, ya los trajo todos.
        $total = $gifts->count() < $filters->shown ? $gifts->count() : $this->catalog->countGifts($filters);

        return [
            'filters' => $filters,
            'gifts' => $gifts,
            'total' => $total,
            'budget' => $filters->budget,
            'audience' => $filters->audience,
            'audiences' => $audiences,
            // Sin resultados se ofrece algo más para mirar.
            'suggestions' => $gifts->isEmpty()
                ? $this->catalog->gifts(new GiftFilters)->take(self::SUGGESTIONS)
                : collect(),
        ];
    }
}
