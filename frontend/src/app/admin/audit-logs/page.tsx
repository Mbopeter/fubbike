"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { fetchAdminAuditLogs } from "@/lib/admin-api";

export default function AdminAuditLogsPage() {
  const [logs, setLogs] = useState<Awaited<ReturnType<typeof fetchAdminAuditLogs>>>([]);
  const [actionFilter, setActionFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const reload = async (filter = actionFilter) => {
    setLogs(await fetchAdminAuditLogs(filter));
  };

  useEffect(() => {
    let active = true;
    fetchAdminAuditLogs()
      .then((data) => {
        if (active) setLogs(data);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load audit logs.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <AdminShell title="Security Audit Logs" subtitle="Immutable history of authentication, order, and admin actions.">
      <div className="space-y-4">
        {error && <ErrorMessage title="Audit Error" message={error} />}

        <div className="flex gap-2">
          <Input
            label="Filter by Action"
            placeholder="e.g. order., payment., auth., role."
            value={actionFilter}
            onChange={(e) => setActionFilter(e.target.value)}
          />
          <Button className="self-end" variant="outline" onClick={() => reload(actionFilter)}>
            Filter
          </Button>
        </div>

        {loading ? (
          <LoadingSection message="Loading security logs..." />
        ) : (
          <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                  <th className="px-4 py-3">Action</th>
                  <th className="px-4 py-3">Actor</th>
                  <th className="px-4 py-3">Target</th>
                  <th className="px-4 py-3">IP</th>
                  <th className="px-4 py-3">Timestamp</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {logs.map((log) => (
                  <tr key={log.id}>
                    <td className="px-4 py-3 font-mono font-bold">{log.action}</td>
                    <td className="px-4 py-3">{log.actor?.email ?? "System / Guest"}</td>
                    <td className="px-4 py-3">
                      {log.auditable_type.split("\\").pop()} #{log.auditable_id ?? "—"}
                    </td>
                    <td className="px-4 py-3 font-mono">{log.ip_address ?? "—"}</td>
                    <td className="px-4 py-3 text-slate-500">
                      {new Date(log.created_at).toLocaleString("en-GB")}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </AdminShell>
  );
}
