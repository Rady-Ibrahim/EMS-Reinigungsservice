<?php

namespace App\Services;

use App\Models\GpsPoint;
use App\Models\TravelTrack;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * Pure service for GPS operations.
 * Handles point recording, validation, and distance calculations.
 * No authentication logic — caller is responsible for auth checks.
 */
class GpsTrackingService
{
    private const EARTH_RADIUS_KM = 6371.0;

    // ── Point recording ────────────────────────────────────────────────────

    /**
     * Record a single GPS breadcrumb point during travel.
     * Idempotent when offline_uuid is provided (offline sync / retries).
     */
    public function recordPoint(TravelTrack $track, array $data): GpsPoint
    {
        $payload = [
            'travel_track_id' => $track->id,
            'user_id'         => $track->user_id,
            'latitude'        => $data['latitude'],
            'longitude'       => $data['longitude'],
            'recorded_at'     => $data['recorded_at'] ?? now(),
            'accuracy_meters' => $data['accuracy_meters'] ?? null,
            'offline_uuid'    => $data['offline_uuid'] ?? null,
            'created_at'      => now(),
        ];

        $offlineUuid = $payload['offline_uuid'] ?? null;
        if ($offlineUuid) {
            $existing = GpsPoint::where('travel_track_id', $track->id)
                ->where('offline_uuid', $offlineUuid)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return GpsPoint::create($payload);
        } catch (QueryException $e) {
            if ($offlineUuid && $this->isUniqueConstraintViolation($e)) {
                $existing = GpsPoint::where('travel_track_id', $track->id)
                    ->where('offline_uuid', $offlineUuid)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $e;
        }
    }

    /**
     * Batch-record multiple GPS points (used for offline sync).
     * Points are inserted in recorded_at order. Duplicate offline_uuid points are
     * ignored so retries/double-syncs are safe.
     *
     * @param  array  $points  — each: {latitude, longitude, recorded_at, accuracy_meters?, offline_uuid?}
     * @return int  Number of points newly inserted
     */
    public function recordBatch(TravelTrack $track, array $points): int
    {
        $rows = [];
        $now  = now()->toDateTimeString();
        $seenUuids = [];

        // Sort by recorded_at before insert
        usort($points, fn($a, $b) => strtotime($a['recorded_at']) - strtotime($b['recorded_at']));

        foreach ($points as $point) {
            if (! $this->validateCoordinates($point['latitude'] ?? null, $point['longitude'] ?? null)) {
                continue;
            }

            $offlineUuid = $point['offline_uuid'] ?? null;
            if ($offlineUuid) {
                if (isset($seenUuids[$offlineUuid])) {
                    continue;
                }
                $seenUuids[$offlineUuid] = true;
            }

            $rows[] = [
                'travel_track_id' => $track->id,
                'user_id'         => $track->user_id,
                'latitude'        => $point['latitude'],
                'longitude'       => $point['longitude'],
                'recorded_at'     => \Carbon\Carbon::parse($point['recorded_at'])->format('Y-m-d H:i:s'),
                'accuracy_meters' => $point['accuracy_meters'] ?? null,
                'offline_uuid'    => $offlineUuid,
                'created_at'      => $now,
            ];
        }

        if (empty($rows)) {
            return 0;
        }

        $existingUuids = [];
        $uuids = array_values(array_filter(array_column($rows, 'offline_uuid')));
        if (! empty($uuids)) {
            $existingUuids = GpsPoint::where('travel_track_id', $track->id)
                ->whereIn('offline_uuid', $uuids)
                ->pluck('offline_uuid')
                ->all();
            $existingUuids = array_flip($existingUuids);
        }

        $rows = array_values(array_filter($rows, function (array $row) use ($existingUuids): bool {
            $uuid = $row['offline_uuid'] ?? null;
            return ! $uuid || ! isset($existingUuids[$uuid]);
        }));

        if (empty($rows)) {
            return 0;
        }

        // insertOrIgnore keeps this safe under concurrent retries / race conditions.
        return GpsPoint::insertOrIgnore($rows);
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        return $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    // ── Distance calculation ───────────────────────────────────────────────

    /**
     * Haversine formula — distance between two coordinates in kilometers.
     */
    public function calculateDistance(
        float $lat1, float $lng1,
        float $lat2, float $lng2
    ): float {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round(self::EARTH_RADIUS_KM * $c, 4);
    }

    /**
     * Total distance of a travel track in kilometers (sum of all segment distances).
     * Returns 0.0 if fewer than 2 points are recorded.
     */
    public function totalTrackDistance(TravelTrack $track): float
    {
        $points = $track->gpsPoints()->get(['latitude', 'longitude', 'recorded_at']);

        if ($points->count() < 2) {
            return 0.0;
        }

        $total = 0.0;
        $prev  = null;

        foreach ($points as $point) {
            if ($prev !== null) {
                $total += $this->calculateDistance(
                    (float) $prev->latitude,
                    (float) $prev->longitude,
                    (float) $point->latitude,
                    (float) $point->longitude
                );
            }
            $prev = $point;
        }

        return round($total, 3);
    }

    /**
     * Check if a coordinate is within a radius of a center point.
     * Used for soft geofencing checks (logging only — never blocking).
     */
    public function isWithinRadius(
        float $lat, float $lng,
        float $centerLat, float $centerLng,
        float $radiusMeters
    ): bool {
        $distanceKm = $this->calculateDistance($lat, $lng, $centerLat, $centerLng);
        return ($distanceKm * 1000) <= $radiusMeters;
    }

    /**
     * Validate that coordinates are within physically possible range.
     */
    public function validateCoordinates(mixed $lat, mixed $lng): bool
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    /**
     * Build a GeoJSON LineString from a track's GPS points.
     * Useful for map rendering in Phase 6.
     */
    public function toGeoJson(TravelTrack $track): array
    {
        $coordinates = $track->gpsPoints()
            ->get(['longitude', 'latitude'])
            ->map(fn($p) => [(float) $p->longitude, (float) $p->latitude])
            ->values()
            ->toArray();

        return [
            'type'     => 'Feature',
            'geometry' => [
                'type'        => 'LineString',
                'coordinates' => $coordinates,
            ],
            'properties' => [
                'travel_track_id' => $track->id,
                'user_id'         => $track->user_id,
            ],
        ];
    }
}
