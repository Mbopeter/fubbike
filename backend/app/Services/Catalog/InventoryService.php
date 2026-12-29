<?php

namespace App\Services\Catalog;

use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Performs transactional inventory adjustments with row locking (`FOR UPDATE`)
 * and records every stock change in the immutable `stock_movements` ledger.
 */
class InventoryService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Adjusts stock safely inside a transaction, preventing negative balances
     * or reducing stock below quantities already reserved by pending orders.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function adjustStock(ProductVariant $variant, array $data, User $actor, Request $request): Inventory
    {
        return DB::transaction(function () use ($variant, $data, $actor, $request): Inventory {
            $inventory = Inventory::query()
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                $inventory = Inventory::query()->create([
                    'product_variant_id' => $variant->id,
                    'quantity_on_hand' => 0,
                    'quantity_reserved' => 0,
                ]);
            }

            $oldQuantity = $inventory->quantity_on_hand;
            $delta = (int) $data['quantity_change'];
            $newQuantity = $oldQuantity + $delta;

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity_change' => ['Stock quantity cannot become negative.'],
                ]);
            }

            if ($newQuantity < $inventory->quantity_reserved) {
                throw ValidationException::withMessages([
                    'quantity_change' => ["Cannot reduce on-hand stock below reserved quantity ({$inventory->quantity_reserved})."],
                ]);
            }

            $inventory->fill([
                'quantity_on_hand' => $newQuantity,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? $inventory->low_stock_threshold,
                'allow_preorder' => $data['allow_preorder'] ?? $inventory->allow_preorder,
                'preorder_eta' => array_key_exists('preorder_eta', $data) ? $data['preorder_eta'] : $inventory->preorder_eta,
                'warehouse_location' => $data['warehouse_location'] ?? $inventory->warehouse_location,
            ])->save();

            StockMovement::query()->create([
                'product_variant_id' => $variant->id,
                'user_id' => $actor->id,
                'movement_type' => $data['movement_type'],
                'quantity_change' => $delta,
                'balance_after' => $newQuantity,
                'reference_type' => ProductVariant::class,
                'reference_id' => $variant->id,
                'notes' => $data['notes'],
            ]);

            $this->auditLogService->record(
                action: 'inventory.adjusted',
                auditableType: Inventory::class,
                auditableId: $inventory->id,
                actor: $actor,
                oldValues: ['quantity_on_hand' => $oldQuantity],
                newValues: ['quantity_on_hand' => $newQuantity, 'movement_type' => $data['movement_type']],
                request: $request
            );

            return $inventory->fresh();
        });
    }
}
