<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Catalog\AdjustInventoryRequest;
use App\Http\Resources\Api\V1\ProductVariantResource;
use App\Http\Resources\Api\V1\StockMovementResource;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Catalog\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin controller for inspecting variant inventory levels, performing
 * transactional stock adjustments, and auditing stock movements.
 */
class AdminInventoryController extends ApiController
{
    public function __construct(
        private readonly InventoryService $inventoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);

        $query = ProductVariant::query()
            ->with(['inventory', 'product:id,name,slug,sku'])
            ->orderBy('id');

        if ($request->boolean('low_stock')) {
            $query->whereHas('inventory', static function ($iq): void {
                $iq->whereRaw('(quantity_on_hand - quantity_reserved) <= low_stock_threshold');
            });
        }

        $paginator = $query->paginate(min(50, max(1, (int) $request->integer('per_page', 20))));

        return $this->success(
            data: ProductVariantResource::collection($paginator->items()),
            message: 'Inventory records retrieved.',
            meta: [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    public function adjust(AdjustInventoryRequest $request, ProductVariant $variant): JsonResponse
    {
        $inventory = $variant->inventory ?? new Inventory(['product_variant_id' => $variant->id]);
        Gate::authorize('adjust', $inventory);

        $updated = $this->inventoryService->adjustStock(
            variant: $variant,
            data: $request->validated(),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: [
                'product_variant_id' => $updated->product_variant_id,
                'quantity_on_hand' => $updated->quantity_on_hand,
                'quantity_reserved' => $updated->quantity_reserved,
                'available_quantity' => $updated->availableQuantity(),
                'availability_status' => $updated->availabilityStatus(),
                'allow_preorder' => (bool) $updated->allow_preorder,
                'preorder_eta' => $updated->preorder_eta?->toDateString(),
            ],
            message: 'Inventory adjusted successfully.'
        );
    }

    public function movements(ProductVariant $variant): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);

        $movements = StockMovement::query()
            ->where('product_variant_id', $variant->id)
            ->with('actor:id,name,email')
            ->latest('id')
            ->paginate(25);

        return $this->success(
            data: StockMovementResource::collection($movements->items()),
            message: 'Stock movements retrieved.',
            meta: [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
            ]
        );
    }
}
