<?php

namespace App\Repositories;

use App\Models\DeliveryZone;

class DeliveryZoneRepository
{
    public function forCity(string $city): ?DeliveryZone
    {
        $city = trim($city);

        if ($city === '') {
            return null;
        }

        return DeliveryZone::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(TRIM(city)) = ?', [strtolower($city)])
            ->orderBy('sort_order')
            ->first();
    }
}
