<?php
declare(strict_types=1);

require_once __DIR__ . '/migrate.php';

const NEARBY_KM = 100;

// Returns [lat, lng] rounded to 2 decimals (about 1 km), or null. The exact position is never stored.
function clean_coords(mixed $lat, mixed $lng): ?array
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return null;
    }
    $lat = (float) $lat;
    $lng = (float) $lng;
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }
    return [round($lat, 2), round($lng, 2)];
}

// Straight-line (haversine) distance in kilometres
function distance_km(array $a, array $b): float
{
    $dLat = deg2rad($b[0] - $a[0]);
    $dLng = deg2rad($b[1] - $a[1]);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;
    return 12742 * asin(min(1.0, sqrt($h)));
}
