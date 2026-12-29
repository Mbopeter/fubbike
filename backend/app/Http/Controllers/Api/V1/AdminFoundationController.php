<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\StoreSetting;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Protected administrative foundation, audit-log inspection, and store configuration controller.
 */
class AdminFoundationController extends ApiController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function dashboardSummary(Request $request): JsonResponse
    {
        return $this->success(
            data: [
                'actor_id' => $request->user()->id,
                'roles' => $request->user()->roles()->pluck('slug')->values()->all(),
            ],
            message: 'Admin dashboard access verified.'
        );
    }

    public function settings(): JsonResponse
    {
        Gate::authorize('viewAny', StoreSetting::class);

        $settings = StoreSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get(['id', 'group', 'key', 'value', 'is_public', 'updated_at'])
            ->map(static function (StoreSetting $setting) {
                $isSensitiveKey = (bool) preg_match('/(secret|password|token|private_key)/i', $setting->key);

                return [
                    'id' => $setting->id,
                    'group' => $setting->group,
                    'key' => $setting->key,
                    'value' => $isSensitiveKey ? '***REDACTED***' : $setting->value,
                    'is_public' => (bool) $setting->is_public,
                    'updated_at' => $setting->updated_at?->toIso8601String(),
                ];
            });

        return $this->success(
            data: $settings,
            message: 'Admin store settings retrieved.'
        );
    }

    public function updateSettings(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StoreSetting::class);

        $validated = $request->validate([
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.key' => ['required', 'string', 'max:120'],
            'settings.*.group' => ['sometimes', 'string', 'max:60'],
            'settings.*.value' => ['nullable'],
            'settings.*.is_public' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            foreach ($validated['settings'] as $item) {
                $existing = StoreSetting::query()->where('key', $item['key'])->first();
                $oldVal = $existing?->value;

                $updated = StoreSetting::query()->updateOrCreate(
                    ['key' => $item['key']],
                    [
                        'group' => $item['group'] ?? ($existing?->group ?? 'general'),
                        'value' => $item['value'],
                        'is_public' => array_key_exists('is_public', $item)
                            ? (bool) $item['is_public']
                            : (bool) ($existing?->is_public ?? false),
                        'updated_by' => $request->user()->id,
                    ]
                );

                $this->auditLogService->record(
                    action: 'setting.updated',
                    auditableType: StoreSetting::class,
                    auditableId: $updated->id,
                    actor: $request->user(),
                    oldValues: ['key' => $updated->key, 'value' => $oldVal],
                    newValues: ['key' => $updated->key, 'value' => $updated->value],
                    request: $request
                );
            }
        });

        return $this->settings();
    }

    public function auditLogs(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AuditLog::class);

        $perPage = min(50, max(1, (int) $request->query('per_page', 25)));
        $query = AuditLog::query()
            ->with('actor:id,name,email')
            ->orderByDesc('id');

        if ($action = trim((string) $request->query('action', ''))) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(static function ($q) use ($search): void {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return $this->paginated(
            paginator: $paginator,
            items: $paginator->getCollection(),
            message: 'Recent audit logs retrieved.'
        );
    }

    public function roles(): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        return $this->success(
            data: Role::query()->with('permissions:id,slug,name')->get(['id', 'name', 'slug', 'description']),
            message: 'RBAC roles retrieved.'
        );
    }

    public function inventoryCheck(): JsonResponse
    {
        return $this->success(message: 'Inventory management permission verified.');
    }

    public function ordersCheck(): JsonResponse
    {
        return $this->success(message: 'Order management permission verified.');
    }
}
