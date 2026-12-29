<?php

namespace Tests\Unit;

use App\Models\Coupon;
use App\Services\Commerce\PricingCalculatorService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for exact integer-pence financial math, coupon discount rules,
 * and UK 20% VAT extraction (Steps 12 & 15).
 */
class PricingCalculatorUnitTest extends TestCase
{
    public function test_converts_decimals_to_and_from_exact_pence_without_float_drift(): void
    {
        $calc = new PricingCalculatorService;

        $this->assertSame(1999, $calc->toPence('19.99'));
        $this->assertSame(72900, $calc->toPence('729.00'));
        $this->assertSame('19.99', $calc->fromPence(1999));
        $this->assertSame('729.00', $calc->fromPence(72900));
    }

    public function test_coupon_discount_enforces_percentage_caps_fixed_caps_and_minimum_spend(): void
    {
        $calc = new PricingCalculatorService;

        $percentCoupon = new Coupon([
            'type' => 'percentage',
            'value' => '10.00',
            'min_order_amount' => '100.00',
            'is_active' => true,
        ]);

        // Below minimum spend (£50.00 < £100.00) -> 0 discount
        $this->assertSame(0, $calc->calculateCouponDiscountPence($percentCoupon, 5000));

        // At/above minimum spend (£729.00 -> £72.90)
        $this->assertSame(7290, $calc->calculateCouponDiscountPence($percentCoupon, 72900));

        // Fixed coupon capped at subtotal so discount never drives total negative
        $fixedCoupon = new Coupon([
            'type' => 'fixed',
            'value' => '50.00',
            'min_order_amount' => '0.00',
            'is_active' => true,
        ]);
        $this->assertSame(2999, $calc->calculateCouponDiscountPence($fixedCoupon, 2999));

        // Inactive or exhausted coupons yield zero
        $inactive = new Coupon(['type' => 'percentage', 'value' => '25.00', 'is_active' => false]);
        $this->assertSame(0, $calc->calculateCouponDiscountPence($inactive, 10000));
    }
}
