<?php

namespace App\Services\Store;

use App\Models\Product;
use Illuminate\Http\Request;

/**
 * Lo que la persona pidió en «¿Qué regalo?»: texto, presupuesto, público y
 * cuántos productos ver. Todo vive en la dirección, así se puede compartir.
 */
final readonly class GiftFilters
{
    public const STEP = 12;

    /** Más allá de esto conviene afinar la búsqueda, no seguir bajando. */
    public const MAX_SHOWN = 240;

    private const MAX_SEARCH = 60;

    private const MAX_WORDS = 6;

    public function __construct(
        public string $search = '',
        public ?int $budget = null,
        public ?string $audience = null,
        public int $shown = self::STEP,
    ) {}

    /**
     * Un valor raro en la dirección se ignora.
     *
     * @param  array<string, string>  $audiences  los públicos que tienen productos
     */
    public static function from(Request $request, array $audiences): self
    {
        $search = $request->query('q');
        $search = is_string($search) ? str_replace("\0", '', mb_scrub($search)) : '';
        $search = trim(mb_substr(trim(preg_replace('/\s+/u', ' ', $search)), 0, self::MAX_SEARCH));

        $budget = $request->query('presupuesto');
        $budget = is_string($budget) && in_array((int) $budget, StoreCatalog::GIFT_BUDGETS, true) ? (int) $budget : null;

        $audience = $request->query('para');
        $audience = is_string($audience) && isset($audiences[$audience]) ? $audience : null;

        $shown = $request->query('mostrar');
        $shown = is_string($shown) ? min(self::MAX_SHOWN, max(self::STEP, (int) $shown)) : self::STEP;

        return new self($search, $budget, $audience, $shown);
    }

    /** @return list<string> las palabras buscadas, sin tildes ni mayúsculas */
    public function words(): array
    {
        $words = preg_split('/ /', Product::fold($this->search), -1, PREG_SPLIT_NO_EMPTY);

        return array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
    }

    /**
     * Los parámetros de la dirección. Al cambiar un filtro se vuelve al
     * primer tramo de productos.
     *
     * @param  array{q?: ?string, presupuesto?: ?int, para?: ?string, mostrar?: ?int}  $changes
     * @return array<string, string|int>
     */
    public function query(array $changes = []): array
    {
        $current = [
            'q' => $this->search,
            'presupuesto' => $this->budget,
            'para' => $this->audience,
            'mostrar' => $changes === [] && $this->shown > self::STEP ? $this->shown : null,
        ];

        return array_filter(array_replace($current, $changes), fn ($value) => $value !== null && $value !== '');
    }

    /** @param  array{q?: ?string, presupuesto?: ?int, para?: ?string, mostrar?: ?int}  $changes */
    public function url(array $changes = []): string
    {
        return route('store.home', $this->query($changes)).'#regalos';
    }

    public static function budgetLabel(int $budget): string
    {
        return $budget === 250 ? 'Bs 250 en adelante' : 'Hasta Bs '.$budget;
    }
}
