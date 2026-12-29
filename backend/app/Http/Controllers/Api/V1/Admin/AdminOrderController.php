<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Orders\RefundOrderRequest;
use App\Http\Requests\Api\V1\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RBAC-protected administrator endpoints for order fulfillment, shipment tracking,
 * payment monitoring, cancellations, and refunds.
 */
class AdminOrderController extends ApiController
{
    public function __construct(
        private readonly OrderManagementService $orderManagementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = Order::query()
            ->with(['items', 'shippingMethod', 'payments', 'shipments'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id');

        if ($status = $request->query('status')) {
            $query->where('status', (string) $status);
        }

        if ($paymentStatus = $request->query('payment_status')) {
            $query->where('payment_status', (string) $paymentStatus);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(static function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return $this->paginated(
            paginator: $paginator,
            items: OrderResource::collection($paginator->getCollection()),
            message: 'Admin orders retrieved.'
        );
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['items', 'shippingMethod', 'coupon', 'payments.transactions', 'shipments']);

        return $this->success(
            data: new OrderResource($order),
            message: 'Order details retrieved.'
        );
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $updated = $this->orderManagementService->updateFulfillmentStatus(
            order: $order,
            newStatus: $request->validated('status'),
            shipmentPayload: $request->validated(),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: new OrderResource($updated),
            message: 'Order status updated.'
        );
    }

    public function refund(RefundOrderRequest $request, Order $order): JsonResponse
    {
        $updated = $this->orderManagementService->refundOrder(
            order: $order,
            amountDecimal: $request->validated('amount') !== null
                ? number_format((float) $request->validated('amount'), 2, '.', '')
                : null,
            reason: (string) ($request->validated('reason') ?: 'requested_by_customer'),
            restockInventory: (bool) ($request->validated('restock') ?? true),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: new OrderResource($updated),
            message: 'Refund processed successfully.'
        );
    }

    public function payments(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = Payment::query()
            ->with([
                'order:id,order_number,customer_email,status,payment_status,grand_total',
                'transactions:id,payment_id,event_type,provider_event_id,amount,status,created_at',
            ])
            ->orderByDesc('id');

        if ($status = $request->query('status')) {
            $query->where('status', (string) $status);
        }

        $paginator = $query->paginate($perPage);

        return $this->paginated(
            paginator: $paginator,
            items: $paginator->getCollection(),
            message: 'Payment monitoring records retrieved.'
        );
    }
}
