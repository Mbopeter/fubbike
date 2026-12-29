import type { NavCategoryItem } from "@/types/design-system";

/**
 * Default navigation taxonomy mirroring the 14-module off-road vehicle and
 * 3-level nested spare-parts architecture. Will hydrate dynamically from
 * `GET /api/v1/categories?tree=1` once catalog pages are wired in later steps.
 */
export const DEFAULT_NAVIGATION_TREE: NavCategoryItem[] = [
  {
    id: "dirt-pit-bikes",
    name: "Dirt & Pit Bikes",
    slug: "dirt-and-pit-bikes",
    href: "/categories/dirt-and-pit-bikes",
    type: "vehicle",
    children: [
      { id: "petrol-pit", name: "Petrol Pit Bikes (50cc–190cc)", slug: "petrol-pit-bikes", href: "/categories/petrol-pit-bikes" },
      { id: "electric-dirt", name: "Electric Dirt Bikes", slug: "electric-dirt-bikes", href: "/categories/electric-dirt-bikes" },
      { id: "youth-dirt", name: "Youth Trail Bikes", slug: "youth-trail-bikes", href: "/categories/youth-trail-bikes" },
    ],
  },
  {
    id: "quad-bikes",
    name: "Quad Bikes",
    slug: "quad-bikes",
    href: "/categories/quad-bikes",
    type: "vehicle",
    children: [
      { id: "mini-quads", name: "Mini Quads", slug: "mini-quads", href: "/categories/mini-quads" },
      { id: "electric-quads", name: "Electric Quads", slug: "electric-quads", href: "/categories/electric-quads" },
      { id: "utility-quads", name: "Sport & Utility Quads", slug: "utility-quads", href: "/categories/utility-quads" },
    ],
  },
  {
    id: "scooters",
    name: "Scooters",
    slug: "scooters",
    href: "/categories/scooters",
    type: "vehicle",
    children: [
      { id: "e-scooters", name: "Electric Scooters", slug: "electric-scooters", href: "/categories/electric-scooters" },
      { id: "stunt-scooters", name: "Stunt Scooters", slug: "stunt-scooters", href: "/categories/stunt-scooters" },
    ],
  },
  {
    id: "electric-bikes",
    name: "Electric Bikes",
    slug: "electric-bikes",
    href: "/categories/electric-bikes",
    type: "vehicle",
    children: [
      { id: "balance-ebikes", name: "Electric Balance Bikes", slug: "electric-balance-bikes", href: "/categories/electric-balance-bikes" },
      { id: "batteries-chargers", name: "Batteries & Chargers", slug: "batteries-chargers", href: "/categories/batteries-chargers" },
    ],
  },
  {
    id: "buggies-karts",
    name: "Buggies & Karts",
    slug: "buggies-and-karts",
    href: "/categories/buggies-and-karts",
    type: "vehicle",
  },
  {
    id: "spare-parts",
    name: "Spare Parts",
    slug: "spare-parts",
    href: "/spare-parts",
    type: "spare_part",
    children: [
      {
        id: "sp-wheels",
        name: "Wheels",
        slug: "spare-parts-wheels",
        href: "/spare-parts/wheels",
        children: [
          { id: "sp-tyres", name: "Tyres & Inner Tubes", slug: "tyres", href: "/spare-parts/wheels/tyres" },
          { id: "sp-chains", name: "Chains & Sprockets", slug: "chains", href: "/spare-parts/wheels/chains" },
          { id: "sp-bearings", name: "Wheel Bearings & Axles", slug: "bearings", href: "/spare-parts/wheels/bearings" },
        ],
      },
      {
        id: "sp-brakes",
        name: "Brakes",
        slug: "spare-parts-brakes",
        href: "/spare-parts/brakes",
        children: [
          { id: "sp-pads", name: "Brake Pads", slug: "brake-pads", href: "/spare-parts/brakes/brake-pads" },
          { id: "sp-calipers", name: "Brake Calipers & Discs", slug: "calipers", href: "/spare-parts/brakes/calipers" },
        ],
      },
      {
        id: "sp-engines",
        name: "Engines",
        slug: "spare-parts-engines",
        href: "/spare-parts/engines",
        children: [
          { id: "sp-carbs", name: "Carburettors & Air Filters", slug: "air-filters", href: "/spare-parts/engines/air-filters" },
          { id: "sp-gaskets", name: "Gaskets, Seals & Service Kits", slug: "gaskets", href: "/spare-parts/engines/gaskets" },
        ],
      },
      {
        id: "sp-suspension",
        name: "Suspension & Controls",
        slug: "spare-parts-suspension",
        href: "/spare-parts/suspension",
        children: [
          { id: "sp-forks", name: "Forks & Shock Absorbers", slug: "forks", href: "/spare-parts/suspension/forks" },
          { id: "sp-throttles", name: "Throttles, Cables & Levers", slug: "controls", href: "/spare-parts/controls" },
        ],
      },
      {
        id: "sp-electrical",
        name: "Electrical & Body",
        slug: "spare-parts-electrical",
        href: "/spare-parts/electrical",
        children: [
          { id: "sp-cdi", name: "Wiring Looms, CDIs & Coils", slug: "cdi", href: "/spare-parts/electrical/cdi" },
          { id: "sp-plastics", name: "Body Plastics & Exhausts", slug: "body-parts", href: "/spare-parts/body-parts" },
        ],
      },
    ],
  },
  {
    id: "helmets-clothing",
    name: "Helmets & Clothing",
    slug: "helmets-and-clothing",
    href: "/categories/helmets-and-clothing",
    type: "gear",
  },
  {
    id: "warehouse-deals",
    name: "Warehouse Deals",
    slug: "warehouse-deals",
    href: "/warehouse-deals",
    type: "general",
  },
  {
    id: "sale",
    name: "Sale",
    slug: "sale",
    href: "/sale",
    type: "general",
  },
];
