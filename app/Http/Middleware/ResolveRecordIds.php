<?php

namespace App\Http\Middleware;

use App\Support\RecordIds;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveRecordIds
{
    private const INPUT = [
        'category' => 'categories', 'category_id' => 'categories',
        'product_id' => 'products', 'product_ids' => 'products',
        'member_id' => 'users', 'order_id' => 'orders',
        'original_order_id' => 'orders', 'inventory_count_id' => 'inventory_counts',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $request->merge($this->normalize($request->input()));

        return $next($request);
    }

    private function normalize(array $values): array
    {
        foreach ($values as $key => $value) {
            $table = self::INPUT[$key] ?? null;
            if ($table === null) {
                if (is_array($value)) {
                    $values[$key] = $this->normalize($value);
                }
            } elseif ($key === 'product_ids' && is_array($value)) {
                $values[$key] = array_map(fn ($id) => RecordIds::resolve($table, $id) ?? $id, $value);
            } elseif ($value !== null) {
                $values[$key] = RecordIds::resolve($table, $value) ?? $value;
            }
        }

        return $values;
    }
}
