import OrderDetailClient from "./OderDetailClient";

export function generateStaticParams() {
  return [{ orderNumber: "placeholder" }];
}

export default function Page() {
  return <OrderDetailClient />;
}
