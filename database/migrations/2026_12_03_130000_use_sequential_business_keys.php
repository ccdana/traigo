<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- También conserva el historial y las referencias emitidas antes del cambio.
            CREATE TEMP TABLE traigo_key_sources (
                relation_name text PRIMARY KEY, column_name text NOT NULL, historical_order text NOT NULL
            ) ON COMMIT DROP;
            INSERT INTO traigo_key_sources VALUES
                ('users', 'id_user', 'created_at, id_user'),
                ('two_factor_challenges', 'id_two_factor_challenge', 'created_at, id_two_factor_challenge'),
                ('categories', 'id_category', 'created_at, id_category'),
                ('products', 'id_product', 'created_at, id_product'),
                ('product_images', 'id_product_image', 'created_at, id_product_image'),
                ('price_change_requests', 'id_price_change_request', 'requested_at, id_price_change_request'),
                ('promotions', 'id_promotion', 'created_at, id_promotion'),
                ('combos', 'id_combo', 'created_at, id_combo'),
                ('orders', 'id_order', 'created_at, id_order'),
                ('quote_requests', 'id_quote_request', 'created_at, id_quote_request'),
                ('cash_closings', 'id_cash_closing', 'business_date, id_cash_closing'),
                ('payments', 'id_payment', 'created_at, id_payment'),
                ('inventory_counts', 'id_inventory_count', 'counted_on, created_at, id_inventory_count'),
                ('bonus_weeks', 'id_bonus_week', 'number'),
                ('kpi_indicators', 'id_kpi_indicator', 'id_kpi_indicator'),
                ('kpi_weekly_results', 'id_kpi_weekly_result', 'week_id, indicator_id'),
                ('kpi_evidence', 'id_kpi_evidence', 'submitted_at, id_kpi_evidence'),
                ('system_deliverables', 'id_system_deliverable', 'due_on, id_system_deliverable');

            -- El desafío de dos pasos continúa usando una credencial opaca pública.
            ALTER TABLE two_factor_challenges ADD COLUMN public_token uuid;
            UPDATE two_factor_challenges SET public_token = id_two_factor_challenge;
            ALTER TABLE two_factor_challenges ALTER COLUMN public_token SET NOT NULL,
                ALTER COLUMN public_token SET DEFAULT gen_random_uuid(), ADD UNIQUE (public_token);

            CREATE TEMP TABLE traigo_uuid_columns ON COMMIT DROP AS
            WITH RECURSIVE links AS (
                SELECT c.conrelid::regclass::text AS relation_name, a.attname::text AS column_name,
                       c.confrelid::regclass::text AS target_table, b.attname::text AS target_column
                FROM pg_constraint c
                CROSS JOIN LATERAL unnest(c.conkey, c.confkey) AS k(source, target)
                JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = k.source
                JOIN pg_attribute b ON b.attrelid = c.confrelid AND b.attnum = k.target
                WHERE c.contype = 'f' AND a.atttypid = 'uuid'::regtype
            ), keys AS (
                SELECT relation_name, column_name COLLATE "C", relation_name AS source_table FROM traigo_key_sources
                UNION
                SELECT links.relation_name, links.column_name, keys.source_table
                FROM links JOIN keys ON keys.relation_name = links.target_table
                    AND keys.column_name = links.target_column
            )
            SELECT * FROM keys
            UNION SELECT 'sessions', 'user_id', 'users'
            UNION SELECT 'personal_access_tokens', 'tokenable_id', 'users'
            UNION SELECT 'audit_logs', 'actor_id', 'users';

            ALTER TABLE traigo_uuid_columns ADD PRIMARY KEY (relation_name, column_name);

            CREATE TEMP TABLE traigo_saved_fks ON COMMIT DROP AS
            SELECT c.conrelid::regclass AS relation, c.conname, pg_get_constraintdef(c.oid) AS definition
            FROM pg_constraint c
            WHERE c.contype = 'f' AND EXISTS (
                SELECT 1 FROM traigo_uuid_columns x
                JOIN pg_attribute a ON a.attrelid = x.relation_name::regclass AND a.attname = x.column_name
                WHERE (a.attrelid = c.conrelid AND a.attnum = ANY(c.conkey))
                   OR (a.attrelid = c.confrelid AND a.attnum = ANY(c.confkey))
            );

            CREATE TEMP TABLE traigo_saved_views ON COMMIT DROP AS
            SELECT ordinal, name, pg_get_viewdef(name::regclass, false) AS definition
            FROM unnest(ARRAY[
                'attendance_marks', 'v_commission_sources', 'v_kpi_results',
                'v_kpi_member_week', 'v_deliverables_member', 'v_member_week_compliance_raw',
                'v_member_week_compliance', 'v_week_collected', 'v_week_bonus', 'v_week_member_bonus'
            ]) WITH ORDINALITY AS v(name, ordinal);

            CREATE TEMP TABLE traigo_saved_triggers ON COMMIT DROP AS
            SELECT t.tgrelid::regclass AS relation, t.tgname, t.tgenabled,
                pg_get_triggerdef(t.oid) AS definition
            FROM pg_trigger t
            WHERE NOT t.tgisinternal AND t.tgrelid IN (
                SELECT relation_name::regclass FROM traigo_uuid_columns
            );

            CREATE FUNCTION pg_temp.traigo_numeric_key(source_table text, old_id uuid)
            RETURNS bigint LANGUAGE plpgsql STABLE STRICT AS $body$
            DECLARE result bigint;
            BEGIN
                SELECT internal_id INTO STRICT result FROM legacy_internal_identifiers
                WHERE relation_name = source_table AND legacy_uuid = old_id;
                RETURN result;
            END;
            $body$;

            DO $body$
            DECLARE
                item record;
                largest bigint;
            BEGIN
                FOR item IN SELECT DISTINCT relation_name FROM traigo_uuid_columns ORDER BY relation_name LOOP
                    EXECUTE format('LOCK TABLE %I IN ACCESS EXCLUSIVE MODE', item.relation_name);
                END LOOP;

                FOR item IN SELECT * FROM traigo_saved_views ORDER BY ordinal DESC LOOP
                    EXECUTE format('DROP VIEW %I', item.name);
                END LOOP;
                FOR item IN SELECT * FROM traigo_saved_fks LOOP
                    EXECUTE format('ALTER TABLE %s DROP CONSTRAINT %I', item.relation, item.conname);
                END LOOP;
                FOR item IN SELECT * FROM traigo_saved_triggers LOOP
                    EXECUTE format('DROP TRIGGER %I ON %s', item.tgname, item.relation);
                END LOOP;

                FOR item IN SELECT * FROM traigo_key_sources LOOP
                    EXECUTE format('INSERT INTO legacy_internal_identifiers
                        SELECT %L, %I, row_number() OVER (ORDER BY %s) FROM %I',
                        item.relation_name, item.column_name, item.historical_order, item.relation_name);
                    EXECUTE format('ALTER TABLE %I ALTER COLUMN %I DROP DEFAULT',
                        item.relation_name, item.column_name);
                END LOOP;

                -- Es posible que una cuenta borrada aún figure en sesiones o en auditoría.
                INSERT INTO legacy_internal_identifiers (relation_name, legacy_uuid, internal_id)
                    SELECT 'users', missing.id,
                        (SELECT coalesce(max(internal_id), 0) FROM legacy_internal_identifiers WHERE relation_name = 'users')
                        + row_number() OVER (ORDER BY missing.id)
                    FROM (
                        SELECT actor_id AS id FROM audit_logs
                        UNION SELECT user_id FROM sessions
                        UNION SELECT tokenable_id FROM personal_access_tokens
                    ) missing
                    WHERE missing.id IS NOT NULL AND NOT EXISTS (
                        SELECT 1 FROM legacy_internal_identifiers
                        WHERE relation_name = 'users' AND legacy_uuid = missing.id
                    );

                FOR item IN
                    SELECT relation_name, string_agg(
                        format('ALTER COLUMN %I TYPE bigint USING pg_temp.traigo_numeric_key(%L, %I)',
                            column_name, source_table, column_name), ', ' ORDER BY column_name) AS changes
                    FROM traigo_uuid_columns GROUP BY relation_name
                LOOP
                    EXECUTE format('ALTER TABLE %I %s', item.relation_name, item.changes);
                END LOOP;

                FOR item IN SELECT * FROM traigo_key_sources LOOP
                    EXECUTE format('ALTER TABLE %I ALTER COLUMN %I ADD GENERATED ALWAYS AS IDENTITY',
                        item.relation_name, item.column_name);
                    SELECT max(internal_id) INTO largest FROM legacy_internal_identifiers
                    WHERE relation_name = item.relation_name;
                    PERFORM setval(pg_get_serial_sequence(item.relation_name, item.column_name),
                        coalesce(largest, 1), largest IS NOT NULL);
                END LOOP;

                FOR item IN SELECT * FROM traigo_saved_fks LOOP
                    EXECUTE format('ALTER TABLE %s ADD CONSTRAINT %I %s', item.relation, item.conname, item.definition);
                END LOOP;
                FOR item IN SELECT * FROM traigo_saved_views ORDER BY ordinal LOOP
                    EXECUTE format('CREATE VIEW %I AS %s', item.name, item.definition);
                END LOOP;
                FOR item IN SELECT * FROM traigo_saved_triggers LOOP
                    EXECUTE item.definition;
                    IF item.tgenabled <> 'O' THEN
                        EXECUTE format('ALTER TABLE %s %s TRIGGER %I', item.relation,
                            CASE item.tgenabled WHEN 'D' THEN 'DISABLE' WHEN 'R' THEN 'ENABLE REPLICA' ELSE 'ENABLE ALWAYS' END,
                            item.tgname);
                    END IF;
                END LOOP;
            END;
            $body$;

            -- Los cuerpos PL/pgSQL no se actualizan cuando cambia una columna.
            DO $body$
            DECLARE name text;
            BEGIN
                FOREACH name IN ARRAY ARRAY['audit_row_change', 'freeze_authorized_member_results', 'enforce_commission_seller']
                LOOP
                    EXECUTE regexp_replace(pg_get_functiondef((name || '()')::regprocedure), '\muuid\M', 'bigint', 'g');
                END LOOP;
            END;
            $body$;

            DROP FUNCTION pg_temp.traigo_numeric_key(text, uuid);

            -- Las claves de negocio siguen garantizando una sola relación.
            ALTER TABLE team_profiles ADD COLUMN id_team_profile bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE inventory ADD COLUMN id_inventory bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE promotion_products ADD COLUMN id_promotion_product bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE combo_items ADD COLUMN id_combo_item bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE order_item_components ADD COLUMN id_order_item_component bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE order_delivery_locations ADD COLUMN id_order_delivery_location bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE inventory_count_items ADD COLUMN id_inventory_count_item bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE bonus_tiers ADD COLUMN id_bonus_tier bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE bonus_week_members ADD COLUMN id_bonus_week_member bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE weekly_closings ADD COLUMN id_weekly_closing bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE weekly_member_results ADD COLUMN id_weekly_member_result bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE settings ADD COLUMN id_setting bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            ALTER TABLE legacy_internal_identifiers ADD COLUMN id_legacy_identifier bigint GENERATED ALWAYS AS IDENTITY UNIQUE;
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Para volver a las claves anteriores, restaura el respaldo previo a la migración.');
    }
};
