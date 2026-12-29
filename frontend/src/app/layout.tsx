import type { Metadata } from "next";
import { CartProvider } from "@/context/CartContext";
import { WishlistProvider } from "@/context/WishlistContext";
import "./globals.css";

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_APP_URL ?? "http://localhost:3000"),
  title: {
    default: "ApexTrail | Off-Road Bikes, Quads, Electric Rides & Genuine Spare Parts",
    template: "%s | ApexTrail",
  },
  description:
    "Specialist UK powersports storefront for off-road pit bikes, quad bikes, electric balance bikes, protective safety gear, and OEM replacement spare parts.",
  openGraph: {
    type: "website",
    siteName: "ApexTrail",
    title: "ApexTrail | Off-Road Bikes, Quads & Genuine Spare Parts",
    description:
      "Shop 4-stroke pit bikes, electric quads, protective gear, and OEM replacement parts with UK courier and freight delivery.",
  },
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en" className="h-full antialiased">
      <body className="min-h-full flex flex-col font-sans">
        <WishlistProvider>
          <CartProvider>{children}</CartProvider>
        </WishlistProvider>
      </body>
    </html>
  );
}
