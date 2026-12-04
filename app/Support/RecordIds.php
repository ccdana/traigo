<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Identidades bigint y traducción de referencias emitidas antes de la migración. */
final class RecordIds
{
    public const ROUTE = '(?:[1-9][0-9]{0,18}|[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12})';

    public static function resolve(string $table, mixed $value): ?int
    {
        if (is_int($value) || (is_string($value) && preg_match('/^[1-9][0-9]{0,18}$/D', $value))) {
            $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            return $number === false ? null : $number;
        }

        if (! is_string($value) || ! Str::isUuid($value)) {
            return null;
        }

        return DB::table('legacy_internal_identifiers')
            ->where('relation_name', $table)->where('legacy_uuid', $value)->value('internal_id');
    }
}
