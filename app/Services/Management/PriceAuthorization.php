<?php

namespace App\Services\Management;

use App\Models\User;
use App\Services\Control\PriceChanges;
use App\Support\Money;
use App\Support\RecordIds;
use Illuminate\Support\Facades\DB;

/** Un cambio de precio, mínimo, comisión o costo que propuso Jime. */
class PriceAuthorization implements AuthorizationKind
{
    private const LABELS = [
        'price_unit_bs' => 'Minorista',
        'price_wholesale_bs' => 'Mayorista',
        'wholesale_min_qty' => 'Mínimo mayorista',
        'commission_pct' => 'Comisión',
        'cost_bs' => 'Costo',
    ];

    public function __construct(private readonly PriceChanges $prices) {}

    public function pending(): array
    {
        return $this->requests()
            ->orderBy('r.requested_at')
            ->get()
            ->map(fn (object $row) => $this->item($row))
            ->all();
    }

    public function detail(string $id): array
    {
        $row = $this->requests()->where('r.id_price_change_request', $this->recordId($id))->first()
            ?? throw Authorizations::gone();
        $product = DB::table('products')->where('id_product', $row->product_id)->first();
        $changes = PriceChanges::requested($row);
        $problem = PriceChanges::problem($product, $changes);
        $blocked = Authorizations::ownRequestMessage($row->requested_by)
            ?? ($problem === null ? null : PriceChanges::outdated($problem));
        $checks = ['Las ventas ya registradas conservan su precio.'];

        if (isset($changes['commission_pct'])) {
            $waiting = PriceChanges::withoutRate($product->id_product)
                ->join('order_items as source_line', 'source_line.id_order_item', '=', 'commissions.order_item_id')
                ->distinct()->count('source_line.order_id');
            array_unshift($checks, 'Las ventas sin % de este producto que no se liquidaron toman esta comisión'
                .($waiting === 0 ? '.' : ($waiting === 1 ? ' (hoy, 1).' : " (hoy, {$waiting}).")));
        }

        if (filled($row->reason)) {
            $checks[] = "Motivo de {$row->requester}: {$row->reason}";
        }

        return [
            ...$this->item($row),
            'pays' => [],
            'unpaid' => [],
            'checks' => $checks,
            'changes' => array_values(array_map(fn (string $column) => [
                'label' => self::LABELS[$column],
                'before' => $this->value($column, $product->{$column}),
                'after' => $this->value($column, $changes[$column]),
            ], array_keys($changes))),
            'can_approve' => $blocked === null,
            'blocked_reason' => $blocked,
        ];
    }

    public function approve(User $direction, string $id): void
    {
        $this->prices->approve($direction, $this->recordId($id));
    }

    public function sendBack(User $direction, string $id, string $reason): void
    {
        $this->prices->reject($direction, $this->recordId($id), $reason);
    }

    private function value(string $column, string|int|null $value): string
    {
        if ($value === null) {
            return match ($column) {
                'commission_pct' => 'Por definir',
                default => 'Sin definir',
            };
        }

        return match ($column) {
            'wholesale_min_qty' => "{$value} u.",
            'commission_pct' => PriceChanges::percent($value),
            default => Money::display(Money::toCents((string) $value)),
        };
    }

    private function item(object $row): array
    {
        return Authorizations::item(
            'price_change',
            $row->id_price_change_request,
            "Precio de {$row->product}",
            $row->requester,
            $row->requested_at,
        );
    }

    private function requests()
    {
        return DB::table('price_change_requests as r')
            ->join('products as p', 'p.id_product', '=', 'r.product_id')
            ->join('users as u', 'u.id_user', '=', 'r.requested_by')
            ->where('r.status', 'pending')
            ->select(['r.*', 'p.name as product', 'u.name as requester']);
    }

    private function recordId(string $id): int
    {
        return RecordIds::resolve('price_change_requests', $id) ?? throw Authorizations::gone();
    }
}
