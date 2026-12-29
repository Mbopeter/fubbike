"use client";

import React, { Suspense } from "react";
import { useParams } from "next/navigation";
import { ProductDetailClient } from "@/components/catalog/ProductDetailClient";
import { LoadingSection } from "@/components/ui";

function ProductInner() {
  const params = useParams<{ slug: string }>();
  return <ProductDetailClient slug={params.slug} />;
}

export default function ProductDetailPage() {
  return (
    <Suspense fallback={<LoadingSection message="Loading product..." />}>
      <ProductInner />
    </Suspense>
  );
}
