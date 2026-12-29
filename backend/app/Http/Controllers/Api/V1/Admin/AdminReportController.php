<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\AuditLog;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Provides protected executive KPI summaries and date-bounded sales analytics
 * computed strictly from authoritative server database records.
 */
class AdminReportController extends ApiController
{
    public function dashboardSummary(Request $request): JsonResponse
    {
        $paidStatuses = ['paid', 'processing', 'dispatched', 'delivered'];

        $revenueTotal = (string) number_format(
            (float) Order::query()->whereIn('status', $paidStatuses)->sum('grand_total'),
            2,
            '.',
            ''
        );

        $lowStockCount = Inventory::query()
            ->whereRaw('(quantity_on_hand - quantity_reserved) <= low_stock_threshold')
            ->count();

        $customersCount = User::query()
            ->whereHas('roles', static fn ($q) => $q->where('slug', 'customer'))
            ->count();

        $recentOrders = Order::query()
            ->orderByDesc('id')
            ->limit(6)
            ->get(['id', 'order_number', 'customer_email', 'status', 'payment_status', 'grand_total', 'placed_at']);

        $recentAuditLogs = AuditLog::query()
            ->with('actor:id,name,email')
            ->orderByDesc('id')
            ->limit(6)
            ->get(['id', 'user_id', 'action', 'auditable_type', 'auditable_id', 'created_at']);

        return $this->success(
            data: [
                'actor_id' => $request->user()->id,
                'roles' => $request->user()->roles()->pluck('slug')->values()->all(),
                'kpis' => [
                    'revenue_total' => $revenueTotal,
                    'orders_count' => Order::query()->count(),
                    'paid_orders_count' => Order::query()->where('payment_status', 'paid')->count(),
                    'pending_orders_count' => Order::query()->where('status', 'pending_payment')->count(),
                    'active_products_count' => Product::query()->where('status', 'active')->count(),
                    'low_stock_count' => $lowStockCount,
                    'customers_count' => $customersCount,
                ],
                'recent_orders' => $recentOrders,
                'recent_audit_logs' => $recentAuditLogs,
            ],
            message: 'Admin dashboard access verified.'
        );
    }

    public function salesReport(Request $request): JsonResponse
    {
        $days = min(365, max(1, (int) $request->query('days', 30)));
        $since = now()->subDays($days)->startOfDay();

        $settledQuery = Order::query()
            ->whereIn('status', ['paid', 'processing', 'dispatched', 'delivered'])
            ->where('created_at', '>=', $since);

        $grossSales = (float) (clone $settledQuery)->sum('grand_total');
        $discountTotal = (float) (clone $settledQuery)->sum('discount_total');
        $shippingTotal = (float) (clone $settledQuery)->sum('shipping_total');
        $taxTotal = (float) (clone $settledQuery)->sum('tax_total');
        $orderCount = (clone $settledQuery)->count();
        $avgOrderValue = $orderCount > 0 ? ($grossSales / $orderCount) : 0.0;

        $statusBreakdown = Order::query()
            ->where('created_at', '>=', $since)
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(grand_total) as total'))
            ->groupBy('status')
            ->get()
            ->map(static fn ($row) => [
                'status' => $row->status,
                'count' => (int) $row->count,
                'total' => number_format((float) $row->total, 2, '.', ''),
            ]);

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['paid', 'processing', 'dispatched', 'delivered'])
            ->where('orders.created_at', '>=', $since)
            ->select(
                'order_items.product_name',
                'order_items.sku',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(order_items.line_total) as revenue')
            )
            ->groupBy('order_items.product_name', 'order_items.sku')
            ->orderByDesc('units_sold')
            ->limit(10)
            ->get()
            ->map(static fn ($row) => [
                'product_name' => $row->product_name,
                'sku' => $row->sku,
                'units_sold' => (int) $row->units_sold,
                'revenue' => number_format((float) $row->revenue, 2, '.', ''),
            ]);

        return $this->success(
            data: [
                'period_days' => $days,
                'since' => $since->toIso8601String(),
                'summary' => [
                    'gross_sales' => number_format($grossSales, 2, '.', ''),
                    'discount_total' => number_format($discountTotal, 2, '.', ''),
                    'shipping_total' => number_format($shippingTotal, 2, '.', ''),
                    'tax_total' => number_format($taxTotal, 2, '.', ''),
                    'settled_orders' => $orderCount,
                    'average_order_value' => number_format($avgOrderValue, 2, '.', ''),
                ],
                'status_breakdown' => $statusBreakdown,
                'top_products' => $topProducts,
            ],
            message: 'Sales report generated.'
        );
    }
}
