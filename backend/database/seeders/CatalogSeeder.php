<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

/**
 * Seeds clearly fictional development categories (including 3-level spare parts),
 * original brands, vehicles, spare parts, protective gear, variants, pricing,
 * inventory, and compatibility mappings.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Brands (100% original fictional names)
        $apexTrail = Brand::query()->updateOrCreate(
            ['slug' => 'apextrail'],
            ['name' => 'ApexTrail', 'description' => 'Performance pit bikes and off-road buggies.', 'is_featured' => true, 'is_active' => true]
        );
        $voltCub = Brand::query()->updateOrCreate(
            ['slug' => 'voltcub'],
            ['name' => 'VoltCub', 'description' => 'Electric balance bikes and youth e-scooters.', 'is_featured' => true, 'is_active' => true]
        );
        $torqueLine = Brand::query()->updateOrCreate(
            ['slug' => 'torqueline'],
            ['name' => 'TorqueLine', 'description' => 'All-terrain quad bikes and OEM replacement components.', 'is_featured' => true, 'is_active' => true]
        );

        // 2. Top-level & Nested Categories
        $dirtBikes = Category::query()->updateOrCreate(
            ['slug' => 'dirt-and-pit-bikes'],
            ['name' => 'Dirt & Pit Bikes', 'type' => 'vehicle', 'sort_order' => 1, 'is_active' => true, 'show_in_mega_menu' => true]
        );
        $quadBikes = Category::query()->updateOrCreate(
            ['slug' => 'quad-bikes'],
            ['name' => 'Quad Bikes', 'type' => 'vehicle', 'sort_order' => 2, 'is_active' => true, 'show_in_mega_menu' => true]
        );
        $electricBikes = Category::query()->updateOrCreate(
            ['slug' => 'electric-bikes'],
            ['name' => 'Electric Bikes', 'type' => 'vehicle', 'sort_order' => 3, 'is_active' => true, 'show_in_mega_menu' => true]
        );
        $helmets = Category::query()->updateOrCreate(
            ['slug' => 'helmets-and-clothing'],
            ['name' => 'Helmets & Clothing', 'type' => 'gear', 'sort_order' => 4, 'is_active' => true, 'show_in_mega_menu' => true]
        );

        // 3-Level Nested Spare Parts Tree: Spare Parts -> Group -> Component
        $spareParts = Category::query()->updateOrCreate(
            ['slug' => 'spare-parts'],
            ['name' => 'Spare Parts', 'type' => 'spare_part', 'sort_order' => 5, 'is_active' => true, 'show_in_mega_menu' => true]
        );
        $brakes = Category::query()->updateOrCreate(
            ['slug' => 'spare-parts-brakes'],
            ['parent_id' => $spareParts->id, 'name' => 'Brakes', 'type' => 'spare_part', 'sort_order' => 1, 'is_active' => true]
        );
        $brakePads = Category::query()->updateOrCreate(
            ['slug' => 'spare-parts-brake-pads'],
            ['parent_id' => $brakes->id, 'name' => 'Brake Pads', 'type' => 'spare_part', 'sort_order' => 1, 'is_active' => true]
        );
        $engines = Category::query()->updateOrCreate(
            ['slug' => 'spare-parts-engines'],
            ['parent_id' => $spareParts->id, 'name' => 'Engines', 'type' => 'spare_part', 'sort_order' => 2, 'is_active' => true]
        );
        $airFilters = Category::query()->updateOrCreate(
            ['slug' => 'spare-parts-air-filters'],
            ['parent_id' => $engines->id, 'name' => 'Air Filters', 'type' => 'spare_part', 'sort_order' => 1, 'is_active' => true]
        );

        // 3. Fictional Products, Variants, Prices, and Inventory
        $pitBike = $this->seedProductWithVariant(
            category: $dirtBikes,
            brand: $apexTrail,
            data: [
                'name' => 'ApexTrail RF-125 4-Stroke Pit Bike (Demo)',
                'slug' => 'apextrail-rf-125-pit-bike',
                'sku' => 'AT-RF125-BASE',
                'product_type' => 'vehicle',
                'condition' => 'new',
                'short_description' => '125cc 4-stroke manual pit bike with hydraulic disc brakes and upside-down forks.',
                'description' => 'Fictional development seed vehicle engineered for closed-course off-road practice.',
                'specifications' => ['engine' => '125cc 4-Stroke', 'transmission' => '4-Speed Manual', 'wheel_size' => '14" Front / 12" Rear'],
                'suitability_notes' => ['seat_height_cm' => 76, 'max_rider_weight_kg' => 85, 'safety_notice' => 'Adult supervision & full MX protective gear required.'],
                'assembly_required' => true,
                'is_featured' => true,
                'is_best_seller' => true,
                'status' => 'active',
            ],
            variantData: ['sku' => 'AT-RF125-ORANGE', 'name' => 'Blaze Orange', 'attributes' => ['color' => 'Orange'], 'weight_kg' => '68.00'],
            regularPrice: '799.00',
            salePrice: '729.00',
            stockQty: 12
        );

        $quadBike = $this->seedProductWithVariant(
            category: $quadBikes,
            brand: $torqueLine,
            data: [
                'name' => 'TorqueLine 1000W Electric Mini Quad (Demo)',
                'slug' => 'torqueline-1000w-electric-mini-quad',
                'sku' => 'TL-Q1000-BASE',
                'product_type' => 'vehicle',
                'condition' => 'new',
                'short_description' => 'Quiet 36V 1000W brushless mini quad with 3-stage parental speed key.',
                'description' => 'Fictional development seed electric quad with forward/reverse selector.',
                'specifications' => ['motor' => '1000W 36V Electric', 'speed_limiter' => '3-Stage Keyed Limiter', 'brakes' => 'Front & Rear Disc'],
                'suitability_notes' => ['seat_to_footrest_cm' => 38, 'max_rider_weight_kg' => 60],
                'assembly_required' => true,
                'is_featured' => true,
                'is_best_seller' => false,
                'status' => 'active',
            ],
            variantData: ['sku' => 'TL-Q1000-BLUE', 'name' => 'Cobalt Blue', 'attributes' => ['color' => 'Blue'], 'weight_kg' => '49.50'],
            regularPrice: '549.00',
            salePrice: null,
            stockQty: 8
        );

        $eBalance = $this->seedProductWithVariant(
            category: $electricBikes,
            brand: $voltCub,
            data: [
                'name' => 'VoltCub 16-Inch Electric Balance Bike — Open Box (Demo)',
                'slug' => 'voltcub-16-electric-balance-bike-warehouse-deal',
                'sku' => 'VC-EB16-WD',
                'product_type' => 'vehicle',
                'condition' => 'warehouse_deal',
                'condition_notes' => 'Outer carton damaged in transit; bike inspected, unused, full warranty applies.',
                'short_description' => 'Lightweight aluminium 24V electric balance bike for developing throttle control.',
                'description' => 'Fictional warehouse-deal listing demonstrating condition notes.',
                'specifications' => ['motor' => '250W Hub Motor', 'wheels' => '16" Pneumatic'],
                'suitability_notes' => ['inside_leg_min_cm' => 45, 'max_rider_weight_kg' => 40],
                'assembly_required' => true,
                'is_featured' => false,
                'is_best_seller' => true,
                'status' => 'active',
            ],
            variantData: ['sku' => 'VC-EB16-WD-RED', 'name' => 'Racing Red (Open Box)', 'attributes' => ['color' => 'Red'], 'weight_kg' => '11.20'],
            regularPrice: '349.00',
            salePrice: '279.00',
            stockQty: 2
        );

        $this->seedProductWithVariant(
            category: $helmets,
            brand: $apexTrail,
            data: [
                'name' => 'ApexTrail Terra-X Youth Motocross Helmet (Demo)',
                'slug' => 'apextrail-terra-x-youth-helmet',
                'sku' => 'AT-HLM-TX',
                'product_type' => 'gear',
                'condition' => 'new',
                'short_description' => 'ECE-certified polycarbonate off-road helmet with removable liner.',
                'description' => 'Fictional protective gear listing.',
                'specifications' => ['shell' => 'ABS Polycarbonate', 'weight' => '1180g'],
                'suitability_notes' => ['sizing_note' => 'Measure head circumference above eyebrows before selecting size.'],
                'assembly_required' => false,
                'is_featured' => false,
                'is_best_seller' => true,
                'status' => 'active',
            ],
            variantData: ['sku' => 'AT-HLM-TX-M', 'name' => 'Youth Medium (51-52cm)', 'attributes' => ['size' => 'YM'], 'weight_kg' => '1.35'],
            regularPrice: '69.99',
            salePrice: '59.99',
            stockQty: 24
        );

        $padPart = $this->seedProductWithVariant(
            category: $brakePads,
            brand: $torqueLine,
            data: [
                'name' => 'TorqueLine Sintered Pit Bike Brake Pads Set (Demo)',
                'slug' => 'torqueline-sintered-brake-pads',
                'sku' => 'TL-SP-PAD01',
                'product_type' => 'spare_part',
                'condition' => 'new',
                'short_description' => 'Heavy-duty sintered replacement brake pads for 110cc–140cc pit bike calipers.',
                'description' => 'Fictional spare part demonstrating 3-level category nesting and vehicle compatibility.',
                'specifications' => ['compound' => 'Sintered Copper Alloy', 'pack_size' => '1 Pair'],
                'assembly_required' => false,
                'is_featured' => false,
                'is_best_seller' => true,
                'status' => 'active',
            ],
            variantData: ['sku' => 'TL-SP-PAD01-STD', 'name' => 'Standard Pair', 'attributes' => ['fitment' => 'Rear/Front Caliper'], 'weight_kg' => '0.25'],
            regularPrice: '14.99',
            salePrice: null,
            stockQty: 60
        );

        $filterPart = $this->seedProductWithVariant(
            category: $airFilters,
            brand: $torqueLine,
            data: [
                'name' => 'TorqueLine 38mm Dual-Foam Pod Air Filter (Demo)',
                'slug' => 'torqueline-38mm-foam-air-filter',
                'sku' => 'TL-SP-AF38',
                'product_type' => 'spare_part',
                'condition' => 'new',
                'short_description' => 'Washable 38mm angled dual-stage foam filter for 125cc carburettors.',
                'description' => 'Fictional engine service spare part.',
                'specifications' => ['neck_diameter' => '38mm', 'material' => 'Dual-density foam'],
                'assembly_required' => false,
                'is_featured' => false,
                'is_best_seller' => false,
                'status' => 'active',
            ],
            variantData: ['sku' => 'TL-SP-AF38-BLK', 'name' => '38mm Angled', 'attributes' => ['diameter' => '38mm'], 'weight_kg' => '0.18'],
            regularPrice: '11.50',
            salePrice: null,
            stockQty: 45
        );

        // 4. Spare-Parts Fitment Compatibility Links
        $pitBike->compatibleParts()->syncWithoutDetaching([
            $padPart->id => ['fitment_notes' => 'Fits front and rear hydraulic calipers on ApexTrail RF-125.'],
            $filterPart->id => ['fitment_notes' => 'Direct clamp-on fitment for standard 22mm/26mm 125cc carburettor intake.'],
        ]);

        // Prevent unused variable lint warning for $quadBike and $eBalance while keeping references clean.
        unset($quadBike, $eBalance);
    }

    /**
     * Helper to seed a product with its primary placeholder image, default variant, price, and stock ledger entry.
     */
    private function seedProductWithVariant(
        Category $category,
        Brand $brand,
        array $data,
        array $variantData,
        string $regularPrice,
        ?string $salePrice,
        int $stockQty
    ): Product {
        $product = Product::query()->updateOrCreate(
            ['slug' => $data['slug']],
            array_merge($data, [
                'category_id' => $category->id,
                'brand_id' => $brand->id,
            ])
        );

        $variant = ProductVariant::query()->updateOrCreate(
            ['sku' => $variantData['sku']],
            array_merge($variantData, [
                'product_id' => $product->id,
                'is_default' => true,
                'is_active' => true,
            ])
        );

        ProductImage::query()->updateOrCreate(
            ['product_id' => $product->id, 'is_primary' => true],
            [
                'product_variant_id' => $variant->id,
                'path' => 'placeholders/'.$product->slug.'.webp',
                'alt_text' => $product->name,
                'sort_order' => 1,
            ]
        );

        Price::query()->updateOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => $variant->id],
            [
                'currency' => 'GBP',
                'regular_price' => $regularPrice,
                'sale_price' => $salePrice,
                'is_active' => true,
            ]
        );

        $inventory = Inventory::query()->updateOrCreate(
            ['product_variant_id' => $variant->id],
            [
                'quantity_on_hand' => $stockQty,
                'quantity_reserved' => 0,
                'low_stock_threshold' => 3,
                'allow_preorder' => false,
                'warehouse_location' => 'DEMO-BAY-A1',
            ]
        );

        if ($inventory->wasRecentlyCreated) {
            StockMovement::query()->create([
                'product_variant_id' => $variant->id,
                'movement_type' => 'restock',
                'quantity_change' => $stockQty,
                'balance_after' => $stockQty,
                'notes' => 'Initial fictional development seed stock.',
            ]);
        }

        return $product;
    }
}
