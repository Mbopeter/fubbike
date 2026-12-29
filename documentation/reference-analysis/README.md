# Step 1: Reference Website Analysis (`funbikes.co.uk`)

## Overview
This directory contains the **Step 1 Reference Website Analysis** for reconstructing an off-road vehicles, electric rides, gear, and spare-parts e-commerce platform inspired by the UX, information architecture, and operational workflows of `https://www.funbikes.co.uk/`.

> **Important Scope & Branding Rule**
> - **No application code** is created in Step 1.
> - All future UI copy, logos, product photography, brand names (using original portfolio brand **ApexTrail**), and descriptions must be **original or properly licensed** — never scraped or copied from the reference domain.
> - Reference observations below are derived from inspecting the public structure and shopping workflows of `funbikes.co.uk`.

---

## Document Index

| File | Contents |
| :--- | :--- |
| [01-site-and-page-analysis.md](./01-site-and-page-analysis.md) | Detailed analysis of all 14 functional areas (Homepage, Header, Mega Menu & Spare Parts, Category Pages, Product Listings, PDP, Search & Filtering, Cart, Checkout, Auth, Customer Account, Footer/Info Pages, Admin Requirements, Responsive Behavior), with explicit Purpose, Visible Components, Interactions, Data, Backend, and Database requirements per page. |
| [02-page-and-component-inventory.md](./02-page-and-component-inventory.md) | Complete route/page inventory (Public, Account, Admin) and reusable React/Next.js component inventory with props, state ownership, and architectural notes. |
| [03-user-journeys-and-flows.md](./03-user-journeys-and-flows.md) | Annotated Mermaid user journey flowcharts and system sequence diagrams (with step-by-step comments) covering vehicle shopping, spare-parts compatibility lookup, cart-to-checkout transactions, customer support/tracking, and admin inventory/fulfillment. |
| [04-technical-requirements.md](./04-technical-requirements.md) | Production Technical Requirements Document (TRD) covering functional/non-functional specs, API boundary standards, security architecture, MySQL 8 database constraints, responsive breakpoints, and original asset policy. |

---

## Key Domain Characteristics Observed on `funbikes.co.uk`
1. **Dual Storefront Model (Complete Vehicles + Deep Spare Parts):** Vehicles (dirt/pit bikes, quads, scooters, electric bikes, ride-ons, buggies/karts) share a storefront with a deeply nested mechanical spare-parts taxonomy (`Wheels`, `Brakes`, `Engines`, `Suspension`, `Electrical`, `Controls`, `Body Parts`, `Exhaust Systems`, `Service Items`).
2. **Suitability & Safety Over Raw Age Labels:** Vehicle pages emphasize rider body measurements (seat height, seat-to-footrest reach, max rider weight) alongside speed limiters, kill switches, and partial-assembly expectations.
3. **Clearance & Pre-Order States:** Listings explicitly separate `In Stock`, `Pre-Order` (estimated arrival), `Sale`, and `Warehouse Deals` (open-box/reduced items with condition notes).
4. **High-Ticket Conversion & Fulfillment:** Monthly finance estimates, warranty tiers (30-day / 6-month defect framework), courier vs. palletized vehicle shipping, and signature-required delivery.
