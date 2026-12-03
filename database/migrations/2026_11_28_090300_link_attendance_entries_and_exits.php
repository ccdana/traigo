<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE attendance_attempts ADD COLUMN entry_attempt_id bigint;
            ALTER TABLE attendance_attempts
                ADD CONSTRAINT attendance_attempts_actor_mark_key UNIQUE (actor_id, id_attempt),
                ADD CONSTRAINT attendance_attempts_entry_fk FOREIGN KEY (actor_id, entry_attempt_id)
                    REFERENCES attendance_attempts (actor_id, id_attempt),
                ADD CONSTRAINT attendance_attempts_entry_only_on_exit CHECK (
                    entry_attempt_id IS NULL OR (outcome = 'accepted' AND kind = 'exit')
                );

            -- Los datos anteriores pueden contener salidas sin entrada o dos
            -- entradas seguidas. Solo se enlaza la pareja inmediata del mismo flujo.
            ALTER TABLE attendance_attempts DISABLE TRIGGER attendance_attempts_immutable;
            WITH ordered AS (
                SELECT id_attempt, kind, lag(id_attempt) OVER stream AS previous_id,
                    lag(kind) OVER stream AS previous_kind
                FROM attendance_attempts
                WHERE outcome = 'accepted'
                WINDOW stream AS (PARTITION BY actor_id, assignment_id ORDER BY received_at, id_attempt)
            )
            UPDATE attendance_attempts AS a SET entry_attempt_id = ordered.previous_id
                FROM ordered
                WHERE a.id_attempt = ordered.id_attempt
                    AND ordered.kind = 'exit' AND ordered.previous_kind = 'entry';
            ALTER TABLE attendance_attempts ENABLE TRIGGER attendance_attempts_immutable;

            CREATE UNIQUE INDEX attendance_one_exit_per_entry
                ON attendance_attempts (entry_attempt_id) WHERE entry_attempt_id IS NOT NULL;
            CREATE INDEX attendance_range_history ON attendance_attempts
                (actor_id, received_at DESC, id_attempt DESC)
                WHERE outcome = 'accepted' AND entry_attempt_id IS NULL;

            CREATE OR REPLACE FUNCTION attendance_validate_pair() RETURNS trigger LANGUAGE plpgsql AS $body$
            BEGIN
                IF NEW.outcome = 'accepted' AND NEW.kind = 'exit' AND (
                    NEW.entry_attempt_id IS NOT NULL OR NEW.assignment_id IS NULL
                ) AND NOT EXISTS (
                    SELECT 1 FROM attendance_attempts AS e
                    WHERE e.id_attempt = NEW.entry_attempt_id AND e.actor_id = NEW.actor_id
                        AND e.assignment_id IS NOT DISTINCT FROM NEW.assignment_id
                        AND e.outcome = 'accepted' AND e.kind = 'entry'
                        AND (e.received_at, e.id_attempt) < (NEW.received_at, NEW.id_attempt)
                ) THEN
                    RAISE EXCEPTION 'La salida debe corresponder a una entrada anterior de la misma persona'
                        USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $body$;

            CREATE TRIGGER attendance_attempts_validate_pair
                BEFORE INSERT ON attendance_attempts FOR EACH ROW EXECUTE FUNCTION attendance_validate_pair();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER attendance_attempts_validate_pair ON attendance_attempts;
            DROP FUNCTION attendance_validate_pair();
            DROP INDEX attendance_range_history;
            DROP INDEX attendance_one_exit_per_entry;
            ALTER TABLE attendance_attempts DROP CONSTRAINT attendance_attempts_entry_fk,
                DROP CONSTRAINT attendance_attempts_actor_mark_key,
                DROP COLUMN entry_attempt_id;
            SQL);
    }
};
