<?php

namespace App\Services\Attendance;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Support\Dates;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class Attendance
{
    public const SITE_CODE = 'PRINCIPAL';

    private const RADIUS_M = 50;

    private const MAX_ACCURACY_M = 30;

    private function accepted(string $actor): Builder
    {
        return DB::table('attendance_attempts')->where('actor_id', $actor)->where('outcome', 'accepted');
    }

    public function history(User $user, int $page): LengthAwarePaginator
    {
        return $this->accepted($user->getKey())->orderByDesc('received_at')->orderByDesc('id_attempt')
            ->paginate(20, ['id_attempt', 'kind', 'business_date', 'received_at'], 'page', $page);
    }

    public static function historyItem(object $mark): array
    {
        return [
            'id' => (string) $mark->id_attempt,
            'kind' => $mark->kind,
            'date' => $mark->business_date,
            'marked_at' => Dates::toApi($mark->received_at),
        ];
    }

    public function periods(User $user, int $page): LengthAwarePaginator
    {
        return DB::table('attendance_attempts as first')
            ->leftJoin('attendance_attempts as finish', 'finish.entry_attempt_id', '=', 'first.id_attempt')
            ->where('first.actor_id', $user->getKey())
            ->where('first.outcome', 'accepted')
            ->whereNull('first.entry_attempt_id')
            ->orderByDesc('first.received_at')->orderByDesc('first.id_attempt')
            ->paginate(20, ['first.id_attempt', 'first.kind', 'first.received_at', 'finish.received_at as exit_at'], 'page', $page);
    }

    public static function periodItem(object $period): array
    {
        return [
            'id' => (string) $period->id_attempt,
            'entry_at' => $period->kind === 'entry' ? Dates::toApi($period->received_at) : null,
            'exit_at' => Dates::toApi($period->kind === 'exit' ? $period->received_at : $period->exit_at),
        ];
    }

    public function status(User $user): array
    {
        $now = now();
        $fence = $this->currentFence($now);
        $canConfigure = self::canConfigure($user);
        $actor = $user->getKey();
        $latest = $this->latest($actor);
        $marks = $this->accepted($actor)->where('business_date', $now->toDateString())
            ->selectRaw('kind, max(received_at) as marked_at')->groupBy('kind')->pluck('marked_at', 'kind');

        return [
            'date' => $now->toDateString(),
            'site' => $fence?->site_name,
            'can_configure' => $canConfigure,
            'radius_m' => self::RADIUS_M,
            'max_accuracy_m' => self::MAX_ACCURACY_M,
            'center' => $canConfigure && $fence !== null ? [
                'latitude' => (float) $fence->center_latitude,
                'longitude' => (float) $fence->center_longitude,
            ] : null,
            'entry_at' => Dates::toApi($marks->get('entry')),
            'exit_at' => Dates::toApi($marks->get('exit')),
            'last_mark_id' => $latest === null ? null : (string) $latest->id_attempt,
            'active_entry_id' => $latest?->kind === 'entry' ? (string) $latest->id_attempt : null,
            'active_entry_at' => $latest?->kind === 'entry' ? Dates::toApi($latest->received_at) : null,
            'next_kind' => $fence === null ? null : self::nextKind($latest),
        ];
    }

    private function latest(string $actor): ?object
    {
        return $this->accepted($actor)->whereNull('assignment_id')
            ->orderByDesc('received_at')->orderByDesc('id_attempt')->first(['id_attempt', 'kind', 'received_at']);
    }

    private static function nextKind(?object $latest): string
    {
        return $latest?->kind === 'entry' ? 'exit' : 'entry';
    }

    public function configure(User $user, float $latitude, float $longitude): array
    {
        if (! self::canConfigure($user)) {
            throw ApiException::forbidden('Solo Jimena y Miguel pueden configurar la sede.');
        }

        return DB::transaction(function () use ($user, $latitude, $longitude): array {
            DB::table('attendance_sites')->insertOrIgnore(['code' => self::SITE_CODE, 'name' => 'Sede principal']);
            $site = DB::table('attendance_sites')->where('code', self::SITE_CODE)->lockForUpdate()->first();
            $now = now();
            $existing = $this->currentFence($now);
            if ($existing !== null && (float) $existing->center_latitude === round($latitude, 6)
                && (float) $existing->center_longitude === round($longitude, 6)
                && (float) $existing->radius_m === (float) self::RADIUS_M
                && (float) $existing->max_accuracy_m === (float) self::MAX_ACCURACY_M
                && $existing->edge_rule === 'center_within') {
                return $this->status($user);
            }
            $policy = DB::table('attendance_policies')->insertGetId([
                'max_accuracy_m' => self::MAX_ACCURACY_M,
                'max_fix_age_seconds' => 90,
                'edge_rule' => 'center_within',
                'created_by' => $user->getKey(),
            ], 'id_policy');
            DB::table('attendance_geofences')->insert([
                'site_id' => $site->id_site,
                'policy_id' => $policy,
                'center_latitude' => $latitude,
                'center_longitude' => $longitude,
                'radius_m' => self::RADIUS_M,
                'valid_from' => self::timestamp($now),
                'created_by' => $user->getKey(),
            ]);

            return $this->status($user);
        });
    }

    private static function canConfigure(User $user): bool
    {
        return in_array($user->role, [UserRole::Control, UserRole::Management], true);
    }

    private function currentFence(Carbon $now): ?object
    {
        return DB::table('attendance_geofences as g')
            ->join('attendance_sites as s', 's.id_site', '=', 'g.site_id')
            ->join('attendance_policies as p', 'p.id_policy', '=', 'g.policy_id')
            ->where('s.code', self::SITE_CODE)->where('g.valid_from', '<=', self::timestamp($now))
            ->orderByDesc('g.valid_from')->first([
                'g.id_geofence', 'g.radius_m', 'g.center_latitude', 'g.center_longitude',
                's.name as site_name', 'p.edge_rule', 'p.max_accuracy_m', 'p.max_fix_age_seconds',
            ]);
    }

    public function mark(User $user, string $clientKey, array $input): array
    {
        $actor = $user->getKey();

        return DB::transaction(function () use ($actor, $clientKey, $input): array {
            // La clave persiste aunque se reinicie la API o se venza la caché.
            DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["attendance:{$actor}"]);
            $kind = $input['kind'];
            $attempt = DB::table('attendance_attempts')->where('actor_id', $actor)->where('client_uuid', $clientKey)->first();

            if ($attempt !== null) {
                if ($attempt->kind !== $kind) {
                    throw ApiException::conflict('idempotency_conflict', 'Esa clave ya se usó para otra marcación.');
                }

                return self::result($attempt->outcome, $attempt->received_at, $attempt->rejection_reason);
            }

            $latest = $this->latest($actor);
            $lastMarkId = $latest === null ? null : (string) $latest->id_attempt;
            if (array_key_exists('previous_mark_id', $input) && $input['previous_mark_id'] !== $lastMarkId) {
                throw ApiException::conflict('mark_state_changed', 'Tu asistencia cambió. Revisa la acción disponible.');
            }

            $fix = Carbon::parse($input['captured_at']);
            DB::table('attendance_sites')->where('code', self::SITE_CODE)->sharedLock()->first();
            $received = now();
            if ($latest !== null && $received->lt(Carbon::parse($latest->received_at))) {
                throw ApiException::conflict('mark_state_changed', 'No se pudo confirmar la hora. Intenta de nuevo.');
            }
            $fence = $this->currentFence($received);
            $accuracy = max(0.001, round((float) $input['accuracy_m'], 3));
            $distance = $fence === null ? null : round(self::distance(
                (float) $input['latitude'], (float) $input['longitude'],
                (float) $fence->center_latitude, (float) $fence->center_longitude,
            ), 3);
            $testedDistance = $distance + ($fence?->edge_rule === 'accuracy_within' ? $accuracy : 0);
            $reason = match (true) {
                $kind !== self::nextKind($latest) => $kind === 'exit' ? 'entry_required' : 'exit_required',
                $fence === null => 'site_unconfigured',
                $fix->gt($received) || $fix->lt($received->copy()->subSeconds((int) $fence->max_fix_age_seconds)) => 'stale_location',
                $accuracy > min(self::MAX_ACCURACY_M, (float) $fence->max_accuracy_m) => 'poor_accuracy',
                $distance > self::RADIUS_M || round($testedDistance, 3) > (float) $fence->radius_m => 'outside_site',
                default => null,
            };
            $outcome = $reason === null ? 'accepted' : 'rejected';

            // Las coordenadas del dispositivo solo se usan para calcular la distancia.
            DB::table('attendance_attempts')->insert([
                'actor_id' => $actor,
                'client_uuid' => $clientKey,
                'geofence_id' => $fence?->id_geofence,
                'kind' => $kind,
                'entry_attempt_id' => $reason === null && $kind === 'exit' ? $latest->id_attempt : null,
                'received_at' => self::timestamp($received),
                'fix_captured_at' => $reason === null ? self::timestamp($fix) : null,
                'distance_m' => $reason === null ? $distance : null,
                'accuracy_m' => $reason === null ? $accuracy : null,
                'outcome' => $outcome,
                'rejection_reason' => $reason,
            ]);

            return self::result($outcome, $received, $reason);
        });
    }

    private static function timestamp(Carbon $date): string
    {
        return $date->format('Y-m-d H:i:s.uP');
    }

    private static function distance(float $latitude, float $longitude, float $siteLatitude, float $siteLongitude): float
    {
        $arc = sin(deg2rad($siteLatitude - $latitude) / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($siteLatitude))
            * sin(deg2rad($siteLongitude - $longitude) / 2) ** 2;

        return 12_742_017.6 * asin(sqrt(min(1.0, max(0.0, $arc))));
    }

    private static function result(string $outcome, Carbon|string $received, ?string $reason): array
    {
        return [
            'accepted' => $outcome === 'accepted',
            'marked_at' => $outcome === 'accepted' ? Dates::toApi($received) : null,
            'reason' => $reason,
            'message' => match ($reason) {
                'entry_required' => 'Primero marca una entrada.',
                'exit_required' => 'Marca la salida de tu entrada anterior.',
                'site_unconfigured' => 'Aún falta configurar la sede.',
                'stale_location' => 'Vuelve a marcar y revisa la hora del teléfono.',
                'poor_accuracy' => 'Activa la ubicación precisa y vuelve a intentar.',
                'outside_site' => 'Acércate a la sede y vuelve a intentar.',
                default => 'Asistencia registrada.',
            },
        ];
    }
}
