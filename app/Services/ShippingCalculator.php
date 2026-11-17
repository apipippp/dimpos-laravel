<?php

namespace App\Services;

class ShippingCalculator
{
    public function __construct(private readonly SettingService $settings) {}

    /**
     * Tiered distance-based shipping fee:
     * - distance <= free_km  => Rp 0 (Gratis)
     * - distance >  free_km  => ceil(distance - free_km) * rate_per_km
     */
    public function calculate(float $distanceKm, ?float $freeKm = null, ?int $ratePerKm = null): int
    {
        $km = max(0.0, round($distanceKm, 2));
        $free = max(0.0, $freeKm ?? (float) $this->settings->get('ongkir_free_km', '2'));
        $rate = max(0, $ratePerKm ?? (int) $this->settings->get('ongkir_rate', '2000'));

        if ($km <= $free) {
            return 0;
        }

        return (int) ceil($km - $free) * $rate;
    }
}
