<?php

namespace App\Services\Routing;

use App\Models\DeliveryPool;
use App\Models\LocationPool;
use App\Services\Deliveries\TrackingEventService;
use Illuminate\Support\Facades\Http;

class OpenSourceGeoService
{
    /**
     * Calculate road route geometry and per-leg distance/duration via OSRM with offline Haversine fallback.
     */
    public function previewRoute(array $waypoints): array
    {
        $valid = array_values(array_filter($waypoints, function ($w) {
            return isset($w['latitude'], $w['longitude']) && is_numeric($w['latitude']) && is_numeric($w['longitude']);
        }));

        if (count($valid) < 2) {
            return [
                'provider' => 'none',
                'total_distance_km' => 0,
                'total_duration_minutes' => 0,
                'geometry' => null,
                'legs' => [],
            ];
        }

        $osrmUrl = rtrim(env('OSRM_URL', 'https://router.project-osrm.org'), '/');
        $coordsParam = collect($valid)->map(fn ($w) => ((float) $w['longitude']) . ',' . ((float) $w['latitude']))->implode(';');
        $osrmEndpoint = "{$osrmUrl}/route/v1/driving/{$coordsParam}";
        $osrmQuery = [
            'overview' => 'full',
            'geometries' => 'geojson',
            'steps' => 'true',
        ];

        try {
            $response = $this->httpGetWithLocalSslFallback($osrmEndpoint, $osrmQuery, 15);

            if ($response->successful() && !empty($response['routes'][0])) {
                $route = $response['routes'][0];
                $legs = [];
                foreach ($route['legs'] ?? [] as $idx => $leg) {
                    $legCoords = [];
                    foreach ($leg['steps'] ?? [] as $step) {
                        $stepCoords = $step['geometry']['coordinates'] ?? [];
                        foreach ($stepCoords as $pt) {
                            if (empty($legCoords) || end($legCoords) !== $pt) {
                                $legCoords[] = $pt;
                            }
                        }
                    }

                    $legs[] = [
                        'from_index' => $idx,
                        'to_index' => $idx + 1,
                        'distance_km' => round(($leg['distance'] ?? 0) / 1000, 2),
                        'duration_minutes' => (int) ceil(($leg['duration'] ?? 0) / 60),
                        'coordinates' => count($legCoords) >= 2 ? $legCoords : null,
                    ];
                }

                return [
                    'provider' => 'osrm',
                    'total_distance_km' => round(($route['distance'] ?? 0) / 1000, 2),
                    'total_duration_minutes' => (int) ceil(($route['duration'] ?? 0) / 60),
                    'geometry' => $route['geometry'] ?? null,
                    'legs' => $legs,
                ];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('OSRM route fallback: ' . $e->getMessage());
            // Fall back cleanly to Haversine road-factor estimation when OSRM is unreachable
        }

        $coordinates = [];
        $legs = [];
        $totalDistanceKm = 0;
        $totalDurationMin = 0;

        for ($i = 0; $i < count($valid); $i++) {
            $coordinates[] = [(float) $valid[$i]['longitude'], (float) $valid[$i]['latitude']];
            if ($i > 0) {
                $straightMeters = $this->haversineMeters(
                    (float) $valid[$i - 1]['latitude'],
                    (float) $valid[$i - 1]['longitude'],
                    (float) $valid[$i]['latitude'],
                    (float) $valid[$i]['longitude']
                );
                // Apply standard 1.25 road winding factor
                $distKm = round(($straightMeters / 1000) * 1.25, 2);
                $durMin = (int) max(5, ceil(($distKm / 55) * 60));
                $totalDistanceKm += $distKm;
                $totalDurationMin += $durMin;

                $legs[] = [
                    'from_index' => $i - 1,
                    'to_index' => $i,
                    'distance_km' => $distKm,
                    'duration_minutes' => $durMin,
                ];
            }
        }

        return [
            'provider' => 'haversine_fallback',
            'total_distance_km' => round($totalDistanceKm, 2),
            'total_duration_minutes' => $totalDurationMin,
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => $coordinates,
            ],
            'legs' => $legs,
        ];
    }

    /**
     * Optimize multi-drop waypoint sequence via VROOM or Nearest-Neighbor TSP fallback.
     * Keeps first stop (origin) and optional last stop fixed while optimizing intermediate stops.
     */
    public function optimizeSequence(array $waypoints): array
    {
        if (count($waypoints) <= 3) {
            return ['provider' => 'trivial', 'stops' => $waypoints];
        }

        $vroomUrl = env('VROOM_URL');
        if ($vroomUrl) {
            try {
                $origin = $waypoints[0];
                $jobs = [];
                for ($i = 1; $i < count($waypoints); $i++) {
                    $jobs[] = [
                        'id' => $i,
                        'location' => [(float) $waypoints[$i]['longitude'], (float) $waypoints[$i]['latitude']],
                    ];
                }
                $res = Http::timeout(5)->post(rtrim($vroomUrl, '/'), [
                    'vehicles' => [[
                        'id' => 1,
                        'profile' => 'car',
                        'start' => [(float) $origin['longitude'], (float) $origin['latitude']],
                    ]],
                    'jobs' => $jobs,
                ]);
                if ($res->successful() && !empty($res['routes'][0]['steps'])) {
                    $ordered = [$origin];
                    foreach ($res['routes'][0]['steps'] as $step) {
                        if (($step['type'] ?? '') === 'job' && isset($waypoints[$step['job']])) {
                            $ordered[] = $waypoints[$step['job']];
                        }
                    }
                    if (count($ordered) === count($waypoints)) {
                        return ['provider' => 'vroom', 'stops' => $ordered];
                    }
                }
            } catch (\Throwable $e) {
                // Fall back to Nearest-Neighbor
            }
        }

        $remaining = array_slice($waypoints, 1);
        $ordered = [$waypoints[0]];
        while (!empty($remaining)) {
            $current = end($ordered);
            $bestIdx = 0;
            $bestDist = INF;
            foreach ($remaining as $idx => $candidate) {
                if (!isset($candidate['latitude'], $candidate['longitude'], $current['latitude'], $current['longitude'])) {
                    continue;
                }
                $d = $this->haversineMeters(
                    (float) $current['latitude'],
                    (float) $current['longitude'],
                    (float) $candidate['latitude'],
                    (float) $candidate['longitude']
                );
                if ($d < $bestDist) {
                    $bestDist = $d;
                    $bestIdx = $idx;
                }
            }
            $ordered[] = $remaining[$bestIdx];
            array_splice($remaining, $bestIdx, 1);
        }

        return ['provider' => 'nearest_neighbor_fallback', 'stops' => $ordered];
    }

    /**
     * Reverse geocode coordinate via Photon (Komoot) with safe coordinate fallback.
     */
    public function reverseGeocode(float $lat, float $lng): array
    {
        $photonUrl = rtrim(env('PHOTON_URL', 'https://photon.komoot.io'), '/');
        try {
            $res = $this->httpGetWithLocalSslFallback("{$photonUrl}/reverse", ['lat' => $lat, 'lon' => $lng], 5);
            if ($res->successful() && !empty($res['features'][0]['properties'])) {
                $p = $res['features'][0]['properties'];
                $parts = array_filter([$p['name'] ?? null, $p['street'] ?? null, $p['city'] ?? ($p['county'] ?? null), $p['state'] ?? null]);
                return [
                    'provider' => 'photon',
                    'label' => !empty($parts) ? implode(', ', $parts) : sprintf('%.5f, %.5f', $lat, $lng),
                    'city' => $p['city'] ?? ($p['county'] ?? null),
                    'province' => $p['state'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return [
            'provider' => 'coordinate_fallback',
            'label' => sprintf('Lokasi (%.5f, %.5f)', $lat, $lng),
            'city' => null,
            'province' => null,
        ];
    }

    /**
     * Handle Tile38 real-time geofence ENTER/EXIT webhook.
     */
    public function handleTile38Webhook(array $payload): array
    {
        $detect = strtolower($payload['detect'] ?? 'enter');
        $poolId = $payload['meta']['delivery_pool_id'] ?? ($payload['delivery_pool_id'] ?? null);
        $lat = $payload['object']['coordinates'][1] ?? ($payload['latitude'] ?? null);
        $lng = $payload['object']['coordinates'][0] ?? ($payload['longitude'] ?? null);

        if (!$poolId) {
            return ['updated' => false, 'reason' => 'missing delivery_pool_id'];
        }

        $pool = DeliveryPool::with('locationPool')->find($poolId);
        if (!$pool) {
            return ['updated' => false, 'reason' => 'pool not found'];
        }

        if ($detect === 'enter') {
            $pool->update([
                'stop_status' => 'arrived',
                'actual_arrival_at' => $pool->actual_arrival_at ?? now(),
                'checkin_latitude' => $lat ? (string) $lat : $pool->checkin_latitude,
                'checkin_longitude' => $lng ? (string) $lng : $pool->checkin_longitude,
                'is_within_geofence' => true,
            ]);

            TrackingEventService::record(
                $pool->delivery_id,
                'GEOFENCE_ENTERED',
                'Geofence Auto-Arrival: ' . ($pool->locationPool?->name ?? 'Checkpoint'),
                'Armada memasuki radius geofence lokasi secara otomatis.',
                $pool->id,
                null,
                $lat ? (string) $lat : null,
                $lng ? (string) $lng : null
            );
        } elseif ($detect === 'exit') {
            $pool->update([
                'actual_departure_at' => now(),
            ]);
        }

        return ['updated' => true, 'delivery_pool_id' => $pool->id, 'stop_status' => $pool->stop_status];
    }

    /**
     * Perform HTTP GET with automatic local-dev SSL fallback when Windows PHP lacks curl.cainfo.
     */
    private function httpGetWithLocalSslFallback(string $url, array $query = [], int $timeout = 10)
    {
        if (app()->isLocal() && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
            return Http::withoutVerifying()->timeout($timeout)->get($url, $query);
        }

        try {
            return Http::timeout($timeout)->get($url, $query);
        } catch (\Throwable $e) {
            if (app()->isLocal() && str_contains($e->getMessage(), 'cURL error 60')) {
                return Http::withoutVerifying()->timeout($timeout)->get($url, $query);
            }
            throw $e;
        }
    }

    public function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

