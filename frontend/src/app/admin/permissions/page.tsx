"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, LoadingSection } from "@/components/ui";
import { fetchAdminRolesAndPermissions, syncAdminRolePermissions } from "@/lib/admin-api";

export default function AdminPermissionsPage() {
  const [data, setData] = useState<Awaited<ReturnType<typeof fetchAdminRolesAndPermissions>> | null>(
    null
  );
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  const reload = async () => {
    setData(await fetchAdminRolesAndPermissions());
  };

  useEffect(() => {
    let active = true;
    fetchAdminRolesAndPermissions()
      .then((res) => {
        if (active) setData(res);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Access restricted to Super Admin.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const togglePerm = async (roleId: number, currentIds: number[], permId: number) => {
    setError(null);
    setMsg(null);
    const nextIds = currentIds.includes(permId)
      ? currentIds.filter((id) => id !== permId)
      : [...currentIds, permId];
    try {
      await syncAdminRolePermissions(roleId, nextIds);
      setMsg("Role permissions synchronized.");
      await reload();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Unable to update role permissions.");
    }
  };

  return (
    <AdminShell
      title="User Permissions & RBAC"
      subtitle="Least-privilege role permission matrix (Super Admin only)."
    >
      {loading && <LoadingSection message="Loading RBAC matrix..." />}
      {error && <ErrorMessage title="Permissions Error" message={error} />}
      {msg && <Alert tone="success" className="mb-4">{msg}</Alert>}

      {!loading && data && (
        <div className="space-y-4">
          {data.roles.map((role) => {
            const assignedIds = role.permissions.map((p) => p.id);
            const isSuperAdmin = role.slug === "super_admin";
            return (
              <section key={role.id} className="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
                <div className="flex items-center justify-between">
                  <div>
                    <h2 className="text-base font-extrabold">{role.name}</h2>
                    <p className="text-xs text-slate-500">{role.description}</p>
                  </div>
                  <Badge tone="neutral">{role.slug}</Badge>
                </div>

                <div className="flex flex-wrap gap-2">
                  {data.permissions.map((perm) => {
                    const checked = assignedIds.includes(perm.id);
                    return (
                      <Button
                        key={perm.id}
                        size="sm"
                        disabled={isSuperAdmin}
                        variant={checked ? "primary" : "outline"}
                        onClick={() => togglePerm(role.id, assignedIds, perm.id)}
                      >
                        {perm.slug}
                      </Button>
                    );
                  })}
                </div>
              </section>
            );
          })}
        </div>
      )}
    </AdminShell>
  );
}
