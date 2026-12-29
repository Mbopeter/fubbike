"use client";

import React, { useEffect, useState } from "react";
import { AdminShell } from "@/components/admin/AdminShell";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { fetchAdminSettings, updateAdminSettings } from "@/lib/admin-api";

export default function AdminSettingsPage() {
  const [settings, setSettings] = useState<Awaited<ReturnType<typeof fetchAdminSettings>>>([]);
  const [drafts, setDrafts] = useState<Record<string, string>>({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    fetchAdminSettings()
      .then((rows) => {
        if (!active) return;
        setSettings(rows);
        const init: Record<string, string> = {};
        for (const r of rows) {
          init[r.key] = typeof r.value === "string" ? r.value : JSON.stringify(r.value);
        }
        setDrafts(init);
      })
      .catch((err) => {
        if (active) setError(err instanceof Error ? err.message : "Unable to load store settings.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setMsg(null);
    try {
      const payload = settings
        .filter((s) => drafts[s.key] !== "***REDACTED***")
        .map((s) => {
          const raw = drafts[s.key] ?? "";
          let parsed: unknown = raw;
          try {
            parsed = JSON.parse(raw);
          } catch {
            parsed = raw;
          }
          return { key: s.key, group: s.group, value: parsed, is_public: s.is_public };
        });
      const updated = await updateAdminSettings(payload);
      setSettings(updated);
      setMsg("Store configuration saved and audit-logged.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Unable to save settings.");
    }
  };

  return (
    <AdminShell title="Store Configuration" subtitle="Manage storefront settings safely.">
      {loading && <LoadingSection message="Loading store settings..." />}
      {error && <ErrorMessage title="Settings Error" message={error} />}
      {msg && <Alert tone="success" className="mb-4">{msg}</Alert>}

      {!loading && settings.length > 0 && (
        <form onSubmit={handleSave} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
          {settings.map((s) => (
            <div key={s.key} className="grid gap-3 border-b border-slate-100 pb-4 sm:grid-cols-3 sm:items-center">
              <div>
                <p className="font-mono text-xs font-bold">{s.key}</p>
                <Badge tone={s.is_public ? "stock" : "neutral"}>
                  {s.is_public ? "Public" : "Internal"} · {s.group}
                </Badge>
              </div>
              <div className="sm:col-span-2">
                <Input
                  aria-label={s.key}
                  disabled={drafts[s.key] === "***REDACTED***"}
                  value={drafts[s.key] ?? ""}
                  onChange={(e) => setDrafts((prev) => ({ ...prev, [s.key]: e.target.value }))}
                />
              </div>
            </div>
          ))}
          <Button type="submit">Save Configuration</Button>
        </form>
      )}
    </AdminShell>
  );
}
