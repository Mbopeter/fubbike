<?php

namespace Tests\Unit;

use App\Models\Inventory;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests verifying inventory sellable counters and status thresholds.
 */
class InventoryModelUnitTest extends TestCase
{
    public function test_available_quantity_never_drops_below_zero(): void
    {
        $inv = new Inventory([
            'quantity_on_hand' => 3,
            'quantity_reserved' => 5,
            'low_stock_threshold' => 2,
            'allow_preorder' => false,
        ]);

        $this->assertSame(0, $inv->availableQuantity());
        $this->assertSame('out_of_stock', $inv->availabilityStatus());
    }

    public function test_computes_in_stock_low_stock_and_preorder_states(): void
    {
        $inStock = new Inventory([
            'quantity_on_hand' => 10,
            'quantity_reserved' => 2,
            'low_stock_threshold' => 3,
            'allow_preorder' => false,
        ]);
        $this->assertSame(8, $inStock->availableQuantity());
        $this->assertSame('in_stock', $inStock->availabilityStatus());

        $lowStock = new Inventory([
            'quantity_on_hand' => 5,
            'quantity_reserved' => 3,
            'low_stock_threshold' => 3,
            'allow_preorder' => false,
        ]);
        $this->assertSame(2, $lowStock->availableQuantity());
        $this->assertSame('low_stock', $lowStock->availabilityStatus());

        $preorder = new Inventory([
            'quantity_on_hand' => 0,
            'quantity_reserved' => 0,
            'low_stock_threshold' => 3,
            'allow_preorder' => true,
        ]);
        $this->assertSame('preorder', $preorder->availabilityStatus());
    }
}
