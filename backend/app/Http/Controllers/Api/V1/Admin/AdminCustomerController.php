<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RBAC-protected administrator endpoints for inspecting storefront customer accounts
 * and managing account activation status without exposing password hashes or tokens.
 */
class AdminCustomerController extends ApiController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));

        $query = User::query()
            ->whereHas('roles', static fn ($q) => $q->where('slug', 'customer'))
            ->select(['id', 'name', 'email', 'phone', 'is_active', 'email_verified_at', 'last_login_at', 'created_at'])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => static fn ($q) => $q->where('payment_status', 'paid')], 'grand_total')
            ->orderByDesc('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(static function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        $items = $paginator->getCollection()->map(static fn (User $customer) => [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'is_active' => (bool) $customer->is_active,
            'orders_count' => (int) ($customer->orders_count ?? 0),
            'total_spent' => number_format((float) ($customer->total_spent ?? 0), 2, '.', ''),
            'last_login_at' => $customer->last_login_at?->toIso8601String(),
            'created_at' => $customer->created_at?->toIso8601String(),
        ]);

        return $this->paginated(
            paginator: $paginator,
            items: $items,
            message: 'Customers retrieved.'
        );
    }

    public function show(User $user): JsonResponse
    {
        $user->load([
            'shippingAddresses:id,user_id,label,recipient_name,city,postal_code,country_code,is_default',
            'orders' => static fn ($q) => $q->orderByDesc('id')->limit(15)->select([
                'id', 'user_id', 'order_number', 'status', 'payment_status', 'grand_total', 'placed_at',
            ]),
        ]);

        return $this->success(
            data: [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => (bool) $user->is_active,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'shipping_addresses' => $user->shippingAddresses,
                'recent_orders' => $user->orders,
            ],
            message: 'Customer profile retrieved.'
        );
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id) {
            return $this->error(message: 'You cannot deactivate your own account.', status: 422);
        }

        if ($user->isAdmin() && ! $request->user()->hasPermission('roles.manage')) {
            return $this->error(message: 'Insufficient privileges to modify staff account status.', status: 403);
        }

        $old = (bool) $user->is_active;
        $user->update(['is_active' => (bool) $validated['is_active']]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $this->auditLogService->record(
            action: 'customer.status_updated',
            auditableType: User::class,
            auditableId: $user->id,
            actor: $request->user(),
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => (bool) $user->is_active],
            request: $request
        );

        return $this->success(
            data: [
                'id' => $user->id,
                'is_active' => (bool) $user->is_active,
            ],
            message: 'Account status updated.'
        );
    }
}
