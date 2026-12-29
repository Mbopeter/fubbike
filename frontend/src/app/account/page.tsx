"use client";

import React, { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { Breadcrumbs, Container, StoreShell } from "@/components/layout";
import { Alert, Badge, Button, ErrorMessage, Input, LoadingSection } from "@/components/ui";
import { useCart } from "@/context/CartContext";
import { useWishlist } from "@/context/WishlistContext";
import {
  cancelCustomerOrder,
  fetchCurrentCustomer,
  fetchCustomerOrders,
  forgotCustomerPassword,
  loginCustomer,
  logoutCustomer,
  registerCustomer,
  resetCustomerPassword,
  type AuthenticatedCustomer,
  type OrderConfirmation,
} from "@/lib/commerce-api";
import { formatGbp } from "@/lib/format";

export default function AccountPage() {
  const cart = useCart();
  const wishlist = useWishlist();
  const [customer, setCustomer] = useState<AuthenticatedCustomer | null>(null);
  const [orders, setOrders] = useState<OrderConfirmation[]>([]);
  const [loading, setLoading] = useState(true);
  const [mode, setMode] = useState<"login" | "register" | "forgot" | "reset">("login");

  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [resetToken, setResetToken] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [authError, setAuthError] = useState<string | null>(null);
  const [actionMsg, setActionMsg] = useState<string | null>(null);

  const loadAccountData = useCallback(async () => {
    setLoading(true);
    try {
      const me = await fetchCurrentCustomer();
      setCustomer(me);
      if (me) {
        const res = await fetchCustomerOrders(1);
        setOrders(res.orders);
      } else {
        setOrders([]);
      }
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    let active = true;
    fetchCurrentCustomer()
      .then(async (me) => {
        if (!active) return;
        setCustomer(me);
        if (me) {
          const res = await fetchCustomerOrders(1);
          if (active) setOrders(res.orders);
        } else {
          setOrders([]);
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const handleAuthSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setAuthError(null);
    setActionMsg(null);
    try {
      if (mode === "forgot") {
        const msg = await forgotCustomerPassword(email.trim());
        setActionMsg(msg || "If an account matches this email, a reset token has been dispatched.");
        return;
      }

      if (mode === "reset") {
        const msg = await resetCustomerPassword({
          token: resetToken.trim(),
          email: email.trim(),
          password,
          password_confirmation: passwordConfirmation,
        });
        setActionMsg(msg || "Password reset successfully. You may now sign in.");
        setMode("login");
        setPassword("");
        setPasswordConfirmation("");
        setResetToken("");
        return;
      }

      if (mode === "login") {
        await loginCustomer(email.trim(), password);
      } else {
        await registerCustomer({
          name: name.trim(),
          email: email.trim(),
          password,
          password_confirmation: passwordConfirmation,
        });
      }
      await Promise.all([cart.refreshCart(), wishlist.refreshWishlist(), loadAccountData()]);
      setPassword("");
      setPasswordConfirmation("");
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : "Authentication failed.");
    } finally {
      setSubmitting(false);
    }
  };

  const handleLogout = async () => {
    await logoutCustomer();
    setCustomer(null);
    setOrders([]);
    await cart.refreshCart();
  };

  const handleCancelOrder = async (orderNumber: string) => {
    setActionMsg(null);
    try {
      await cancelCustomerOrder(orderNumber, "Cancelled from customer account history.");
      setActionMsg(`Order ${orderNumber} cancelled and reserved stock released.`);
      await loadAccountData();
    } catch (err) {
      setAuthError(err instanceof Error ? err.message : "Unable to cancel order.");
    }
  };

  return (
    <StoreShell>
      <Container className="space-y-6 py-8 sm:py-10">
        <Breadcrumbs items={[{ label: "Home", href: "/" }, { label: "My Account" }]} />

        {loading && <LoadingSection message="Loading your account & order history..." />}

        {!loading && !customer && (
          <div className="mx-auto max-w-lg space-y-5 rounded-[2px] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 sm:p-8">
            <div className="flex flex-wrap gap-2 border-b border-[var(--color-border)] pb-3">
              <Button
                type="button"
                variant={mode === "login" ? "primary" : "ghost"}
                size="sm"
                onClick={() => {
                  setAuthError(null);
                  setActionMsg(null);
                  setMode("login");
                }}
              >
                Sign In
              </Button>
              <Button
                type="button"
                variant={mode === "register" ? "primary" : "ghost"}
                size="sm"
                onClick={() => {
                  setAuthError(null);
                  setActionMsg(null);
                  setMode("register");
                }}
              >
                Create Account
              </Button>
              <Button
                type="button"
                variant={mode === "forgot" || mode === "reset" ? "primary" : "ghost"}
                size="sm"
                onClick={() => {
                  setAuthError(null);
                  setActionMsg(null);
                  setMode("forgot");
                }}
              >
                Reset Password
              </Button>
            </div>

            <h1 className="text-2xl font-extrabold">
              {mode === "login"
                ? "Customer Sign In"
                : mode === "register"
                  ? "Create ApexTrail Account"
                  : mode === "forgot"
                    ? "Recover Account Password"
                    : "Enter Password Reset Token"}
            </h1>

            {actionMsg && <Alert tone="success">{actionMsg}</Alert>}
            {authError && <ErrorMessage title="Account Error" message={authError} />}

            <form onSubmit={handleAuthSubmit} className="space-y-4">
              {mode === "register" && (
                <Input
                  label="Full Name"
                  required
                  placeholder="Alex Mercer"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                />
              )}
              <Input
                label="Email Address"
                type="email"
                required
                placeholder="you@example.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
              />
              {mode === "reset" && (
                <Input
                  label="Reset Token"
                  required
                  placeholder="Paste the token sent to your email"
                  value={resetToken}
                  onChange={(e) => setResetToken(e.target.value)}
                />
              )}
              {(mode === "login" || mode === "register" || mode === "reset") && (
                <Input
                  label={mode === "reset" ? "New Password" : "Password"}
                  type="password"
                  required
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                />
              )}
              {(mode === "register" || mode === "reset") && (
                <Input
                  label="Confirm Password"
                  type="password"
                  required
                  value={passwordConfirmation}
                  onChange={(e) => setPasswordConfirmation(e.target.value)}
                />
              )}
              <Button type="submit" fullWidth isLoading={submitting}>
                {mode === "login"
                  ? "Sign In & View Orders"
                  : mode === "register"
                    ? "Register Account"
                    : mode === "forgot"
                      ? "Send Password Reset Link"
                      : "Confirm New Password"}
              </Button>
            </form>

            {(mode === "forgot" || mode === "reset") && (
              <div className="text-center text-xs text-[var(--color-ink-muted)]">
                {mode === "forgot" ? (
                  <button
                    type="button"
                    onClick={() => setMode("reset")}
                    className="font-semibold text-[var(--color-brand-primary)] hover:underline cursor-pointer"
                  >
                    Already have a reset token? Enter it here →
                  </button>
                ) : (
                  <button
                    type="button"
                    onClick={() => setMode("forgot")}
                    className="font-semibold text-[var(--color-brand-primary)] hover:underline cursor-pointer"
                  >
                    ← Request a new reset token
                  </button>
                )}
              </div>
            )}
          </div>
        )}

        {!loading && customer && (
          <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6">
              <div>
                <h1 className="text-2xl font-extrabold">Welcome back, {customer.name}</h1>
                <p className="text-sm text-[var(--color-ink-muted)]">{customer.email}</p>
              </div>
              <Button variant="outline" size="sm" onClick={handleLogout}>
                Sign Out
              </Button>
            </div>

            {actionMsg && <Alert tone="success">{actionMsg}</Alert>}
            {authError && <ErrorMessage title="Action Error" message={authError} />}

            <section className="space-y-4">
              <h2 className="text-xl font-extrabold">Order History ({orders.length})</h2>

              {orders.length === 0 ? (
                <div className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-8 text-center">
                  <p className="text-sm text-[var(--color-ink-muted)]">
                    No orders found on your account yet.
                  </p>
                  <Link
                    href="/"
                    className="mt-4 inline-flex h-10 items-center rounded-lg bg-[var(--color-brand-primary)] px-5 text-sm font-semibold text-white"
                  >
                    Shop Vehicles & Spares
                  </Link>
                </div>
              ) : (
                <div className="space-y-3">
                  {orders.map((order) => (
                    <div
                      key={order.id}
                      className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5"
                    >
                      <div className="space-y-1">
                        <Link
                          href={`/account/orders/${encodeURIComponent(order.order_number)}`}
                          className="text-base font-extrabold text-[var(--color-foreground)] hover:text-[var(--color-brand-primary)]"
                        >
                          {order.order_number}
                        </Link>
                        <p className="text-xs text-[var(--color-ink-muted)]">
                          {order.items.length} item line(s) · Total {formatGbp(order.grand_total)}
                        </p>
                      </div>

                      <div className="flex flex-wrap items-center gap-2">
                        <Badge tone="preorder">{order.status.replace("_", " ").toUpperCase()}</Badge>
                        <Badge
                          tone={
                            order.payment_status === "paid"
                              ? "stock"
                              : order.payment_status === "failed"
                                ? "out-of-stock"
                                : "low-stock"
                          }
                        >
                          {order.payment_status.replace("_", " ").toUpperCase()}
                        </Badge>
                        {order.status === "pending_payment" &&
                          order.payment_status !== "paid" && (
                            <Button
                              size="sm"
                              variant="outline"
                              onClick={() => handleCancelOrder(order.order_number)}
                            >
                              Cancel
                            </Button>
                          )}
                        <Link
                          href={`/account/orders/${encodeURIComponent(order.order_number)}`}
                          className="inline-flex h-9 items-center rounded-lg border border-[var(--color-border-strong)] px-3 text-xs font-semibold hover:bg-[var(--color-surface-muted)]"
                        >
                          Manage →
                        </Link>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </section>
          </div>
        )}
      </Container>
    </StoreShell>
  );
}
