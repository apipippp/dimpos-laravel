<?php

namespace Tests\Unit;

use App\Services\SettingService;
use App\Services\ShippingCalculator;
use Tests\TestCase;

class ShippingCalculatorTest extends TestCase
{
    public function test_shipping_is_free_at_or_below_free_radius(): void
    {
        $calc = new ShippingCalculator(app(SettingService::class));

        $this->assertSame(0, $calc->calculate(0.0, 2.0, 2000));
        $this->assertSame(0, $calc->calculate(1.5, 2.0, 2000));
        $this->assertSame(0, $calc->calculate(2.0, 2.0, 2000));
        $this->assertSame(0, $calc->calculate(-3.0, 2.0, 2000));
    }

    public function test_shipping_rounds_excess_distance_up_per_kilometer(): void
    {
        $calc = new ShippingCalculator(app(SettingService::class));

        // 2.1 km -> 0.1 km excess -> ceil(0.1) = 1 km -> Rp 2.000
        $this->assertSame(2000, $calc->calculate(2.1, 2.0, 2000));

        // 4.3 km -> 2.3 km excess -> ceil(2.3) = 3 km -> Rp 6.000
        $this->assertSame(6000, $calc->calculate(4.3, 2.0, 2000));

        // Custom rule: free 3 km, Rp 3.500/km -> 4.1 km = 2 * 3500 = 7000
        $this->assertSame(7000, $calc->calculate(4.1, 3.0, 3500));
    }
}
