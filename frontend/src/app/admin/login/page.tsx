"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Button, ErrorMessage, Input } from "@/components/ui";
import { adminLogin } from "@/lib/admin-api";

export default function AdminLoginPage() {
  const router = useRouter();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await adminLogin(email.trim(), password);
      router.replace("/admin");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Administrator authentication failed.");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="flex min-h-screen items-center justify-center bg-[#f7f7f7] p-6">
      <div className="w-full max-w-md space-y-6 rounded-[2px] border border-neutral-200 bg-white p-8">
        <div className="space-y-1">
          <p className="text-xs font-bold uppercase tracking-wider text-orange-600">
            ApexTrail Operations
          </p>
          <h1 className="text-2xl font-extrabold text-neutral-950">Administrator Sign In</h1>
          <p className="text-xs text-neutral-500">
            Protected by Sanctum RBAC. Customer accounts are denied at login.
          </p>
        </div>

        {error && <ErrorMessage title="Access Denied" message={error} />}

        <form onSubmit={handleSubmit} className="space-y-4">
          <Input
            label="Admin Email"
            type="email"
            required
            placeholder="admin@apextrail.co.uk"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
          />
          <Input
            label="Password"
            type="password"
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
          <Button type="submit" fullWidth isLoading={submitting}>
            Sign In to Admin Portal
          </Button>
        </form>

        <div className="border-t border-slate-200 pt-4 text-center">
          <Link href="/" className="text-xs font-semibold text-slate-600 hover:text-orange-600">
            ← Back to Storefront
          </Link>
        </div>
      </div>
    </div>
  );
}
