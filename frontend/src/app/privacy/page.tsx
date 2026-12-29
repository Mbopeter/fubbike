import { StoreInfoPage } from "@/components/layout/StoreInfoPage";

export default function PrivacyPage() {
  return (
    <StoreInfoPage
      title="Privacy Policy"
      subtitle="How customer session cookies, addresses, and order records are safeguarded."
      sectionLabel="Privacy Policy"
      highlights={[
        {
          heading: "HTTP-Only Session Cookies",
          body: "Authentication uses Sanctum HTTP-only cookies and CSRF protection so tokens are never exposed to browser scripts.",
        },
        {
          heading: "Payment Security",
          body: "Raw card details are never stored on application servers; payment webhooks are verified server-side.",
        },
      ]}
    />
  );
}
