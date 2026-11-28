<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['referral', 'social_media', 'traigo_contact'] as $origin) {
            DB::statement("ALTER TYPE order_origin ADD VALUE IF NOT EXISTS '{$origin}'");
        }
        foreach (['in_store', 'intercity', 'agreed_point'] as $type) {
            DB::statement("ALTER TYPE delivery_type ADD VALUE IF NOT EXISTS '{$type}'");
        }

        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_delivery_chk');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_delivery_chk CHECK (
            delivery_type::text IN ('pickup', 'in_store') OR shipping_address IS NOT NULL
        )");
    }

    public function down(): void
    {
        // Se conservan los valores y la restricción ampliada para poder leer los pedidos existentes.
    }
};
