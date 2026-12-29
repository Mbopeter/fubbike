<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Orders\CancelOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Authenticated customer endpoints for viewing order history, inspecting
 * immutable order/shipment details, and cancelling unpaid orders.
 */
class CustomerOrderController extends ApiController
{
    public function __construct(
        private readonly OrderManagementService $orderManagementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 10)));

        $paginator = Order::query()
            ->where('user_id', $user->id)
            ->with(['items', 'shippingMethod', 'payments', 'shipments'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return $this->paginated(
            paginator: $paginator,
            items: OrderResource::collection($paginator->getCollection()),
            message: 'Customer order history retrieved.'
        );
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items', 'shippingMethod', 'coupon', 'payments', 'shipments'])
            ->firstOrFail();

        if ($order->user_id !== $request->user()->id) {
            return $this->error(message: 'You are not authorized to view this order.', status: 403);
        }

        return $this->success(
            data: new OrderResource($order),
            message: 'Order retrieved.'
        );
    }

    public function cancel(CancelOrderRequest $request, string $orderNumber): JsonResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if ($order->user_id !== $request->user()->id) {
            return $this->error(message: 'You are not authorized to cancel this order.', status: 403);
        }

        $updated = $this->orderManagementService->cancelUnpaidOrder(
            order: $order,
            reason: (string) ($request->validated('reason') ?: 'Cancelled by customer.'),
            actor: $request->user(),
            request: $request
        );

        return $this->success(
            data: new OrderResource($updated),
            message: 'Order cancelled and reserved stock released.'
        );
    }
}
