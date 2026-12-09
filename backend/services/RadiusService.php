<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Config\Env;
use TelMe\Helpers\GeoHelper;

final class RadiusService
{
    /**
     * @return array{nama: string, latitude: float, longitude: float, radius_km: float}
     */
    public function getCampusConfig(): array
    {
        return [
            'nama' => Env::get('CAMPUS_NAME', 'Telkom University') ?? 'Telkom University',
            'latitude' => Env::getFloat('CAMPUS_LAT', -6.9730000),
            'longitude' => Env::getFloat('CAMPUS_LNG', 107.6305000),
            'radius_km' => Env::getFloat('CAMPUS_RADIUS_KM', 2.0),
        ];
    }

    public function distanceFromCampusKm(float $lat, float $lng): float
    {
        $campus = $this->getCampusConfig();
        return GeoHelper::distanceKm($campus['latitude'], $campus['longitude'], $lat, $lng);
    }

    public function isWithinCampusRadius(float $lat, float $lng): bool
    {
        $campus = $this->getCampusConfig();
        return $this->distanceFromCampusKm($lat, $lng) <= $campus['radius_km'];
    }

    public function distanceFromReferenceKm(float $lat, float $lng, ?float $userLat, ?float $userLng): float
    {
        if ($userLat !== null && $userLng !== null) {
            return GeoHelper::distanceKm($userLat, $userLng, $lat, $lng);
        }
        return $this->distanceFromCampusKm($lat, $lng);
    }
}
