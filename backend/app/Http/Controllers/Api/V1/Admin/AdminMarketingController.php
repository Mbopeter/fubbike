<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\Coupon;
use App\Models\Discount;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages promotional catalog discounts and checkout coupon codes (`discounts.manage`).
 */
class AdminMarketingController extends ApiController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function discountsIndex(): JsonResponse
    {
        $discounts = Discount::query()->orderByDesc('id')->get();

        return $this->success(data: $discounts, message: 'Discounts retrieved.');
    }

    public function storeDiscount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:140'],
            'code' => ['nullable', 'string', 'max:60', 'unique:discounts,code'],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'priority' => ['sometimes', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return $this->error(message: 'Percentage discount cannot exceed 100%.', status: 422);
        }

        $discount = Discount::query()->create([
            'name' => trim($validated['name']),
            'code' => isset($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'type' => $validated['type'],
            'value' => number_format((float) $validated['value'], 2, '.', ''),
            'priority' => (int) ($validated['priority'] ?? 0),
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->auditLogService->record(
            action: 'discount.created',
            auditableType: Discount::class,
            auditableId: $discount->id,
            actor: $request->user(),
            newValues: ['name' => $discount->name, 'type' => $discount->type, 'value' => $discount->value],
            request: $request
        );

        return $this->success(data: $discount, message: 'Discount created.', status: 201);
    }

    public function updateDiscount(Request $request, Discount $discount): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:140'],
            'type' => ['sometimes', 'in:percentage,fixed'],
            'value' => ['sometimes', 'numeric', 'min:0.01'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $discount->update($validated);

        $this->auditLogService->record(
            action: 'discount.updated',
            auditableType: Discount::class,
            auditableId: $discount->id,
            actor: $request->user(),
            newValues: $validated,
            request: $request
        );

        return $this->success(data: $discount->fresh(), message: 'Discount updated.');
    }

    public function destroyDiscount(Request $request, Discount $discount): JsonResponse
    {
        $discount->delete();

        $this->auditLogService->record(
            action: 'discount.deleted',
            auditableType: Discount::class,
            auditableId: $discount->id,
            actor: $request->user(),
            request: $request
        );

        return $this->success(message: 'Discount deleted.');
    }

    public function couponsIndex(): JsonResponse
    {
        $coupons = Coupon::query()->orderByDesc('id')->get();

        return $this->success(data: $coupons, message: 'Coupons retrieved.');
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:60', 'unique:coupons,code'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['sometimes', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return $this->error(message: 'Percentage coupon cannot exceed 100%.', status: 422);
        }

        $coupon = Coupon::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'type' => $validated['type'],
            'value' => number_format((float) $validated['value'], 2, '.', ''),
            'min_order_amount' => number_format((float) ($validated['min_order_amount'] ?? 0), 2, '.', ''),
            'max_uses' => $validated['max_uses'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->auditLogService->record(
            action: 'coupon.created',
            auditableType: Coupon::class,
            auditableId: $coupon->id,
            actor: $request->user(),
            newValues: ['code' => $coupon->code, 'type' => $coupon->type, 'value' => $coupon->value],
            request: $request
        );

        return $this->success(data: $coupon, message: 'Coupon created.', status: 201);
    }

    public function updateCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'in:percentage,fixed'],
            'value' => ['sometimes', 'numeric', 'min:0.01'],
            'min_order_amount' => ['sometimes', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $coupon->update($validated);

        $this->auditLogService->record(
            action: 'coupon.updated',
            auditableType: Coupon::class,
            auditableId: $coupon->id,
            actor: $request->user(),
            newValues: $validated,
            request: $request
        );

        return $this->success(data: $coupon->fresh(), message: 'Coupon updated.');
    }

    public function destroyCoupon(Request $request, Coupon $coupon): JsonResponse
    {
        $coupon->delete();

        $this->auditLogService->record(
            action: 'coupon.deleted',
            auditableType: Coupon::class,
            auditableId: $coupon->id,
            actor: $request->user(),
            request: $request
        );

        return $this->success(message: 'Coupon deleted.');
    }
}
