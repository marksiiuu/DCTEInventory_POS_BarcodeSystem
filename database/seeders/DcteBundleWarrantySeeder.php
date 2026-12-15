<?php

namespace Database\Seeders;

use App\Models\{Brand, Category, PcBundle, PcBundleItem, Product, User};
use App\Services\StockService;
use App\Support\Warranty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample warranty, product, and PC bundle data adapted to the DCTE schema.
 *
 * Run: php artisan db:seed --class=DcteBundleWarrantySeeder
 */
class DcteBundleWarrantySeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $userId = User::value('id');

        // Warranty definitions mapped from sample policy codes to Warranty::normalize + warranty_terms.
        $policies = [
            'W-CPU'   => ['value' => 3,  'unit' => 'years', 'terms' => 'Processor Warranty: Replacement for manufacturing defects. Excludes: Bent or burnt pins, physical damage, overclocking damage.'],
            'W-GPU'   => ['value' => 3,  'unit' => 'years', 'terms' => 'Graphics Card Warranty: Repair or replacement for manufacturing defects. Excludes: Physical damage, burnt components, removed warranty seal, mining use.'],
            'W-MOBO'  => ['value' => 3,  'unit' => 'years', 'terms' => 'Motherboard Warranty: Repair or replacement for manufacturing defects. Excludes: Bent socket pins, liquid damage, burnt traces, physical damage.'],
            'W-RAM'   => ['value' => 5,  'unit' => 'years', 'terms' => 'Memory Warranty: Replacement for defects under normal use. Excludes: Physical damage, burnt contacts, overvoltage.'],
            'W-SSD'   => ['value' => 3,  'unit' => 'years', 'terms' => 'SSD Warranty: Replacement for defects within rated endurance. Excludes: Physical damage, exceeded TBW, data loss.'],
            'W-PSU'   => ['value' => 3,  'unit' => 'years', 'terms' => 'Power Supply Warranty: Repair or replacement for manufacturing defects. Excludes: Burnt due to power surge, physical or liquid damage, tampering.'],
            'W-CASE'  => ['value' => 30, 'unit' => 'days',  'terms' => 'Case Warranty: Replacement for defective fans, LEDs or panels on delivery. Excludes: Scratches, dents, broken glass or panels after release.'],
            'W-BNDL'  => ['value' => 90, 'unit' => 'days',  'terms' => 'Complete PC Build Service: Free labor for assembly, cable and setup issues. Excludes: Software issues, customer-installed parts, physical damage.'],
            'W-USED'  => ['value' => 30, 'unit' => 'days',  'terms' => 'Pre-owned Store Warranty: Store replacement or refund if tested part fails. Excludes: Physical damage, liquid damage, removed warranty seal.'],
            'W-USED7' => ['value' => 7,  'unit' => 'days',  'terms' => 'Pre-owned 7-day Test Warranty: Replacement if defective within 7 days. Excludes: Physical damage, user-caused damage.'],
        ];

        $products = [
            // Budget / school build
            'CPU-R5-5600G'   => ['AMD Ryzen 5 5600G',                        'AMD',      'Processor',     'brand_new', 6500,  10, 'W-CPU'],
            'MB-GB-A520M'    => ['Gigabyte A520M K V2',                      'Gigabyte', 'Motherboard',   'brand_new', 3200,  10, 'W-MOBO'],
            'RAM-KF-16-D4'   => ['Kingston Fury Beast 16GB (2x8) DDR4 3200', 'Kingston', 'Memory',        'brand_new', 2100,  15, 'W-RAM'],
            'SSD-KS-NV2-500' => ['Kingston NV2 500GB NVMe',                  'Kingston', 'Storage',       'brand_new', 1800,  20, 'W-SSD'],
            'PSU-DC-PF450'   => ['DeepCool PF450 450W',                      'DeepCool', 'Power Supply',  'brand_new', 1900,  12, 'W-PSU'],
            'CASE-DC-MX40'   => ['DeepCool Matrexx 40',                      'DeepCool', 'Case',          'brand_new', 1500,  12, 'W-CASE'],

            // 1080p gaming build
            'CPU-R5-5600'    => ['AMD Ryzen 5 5600',                         'AMD',      'Processor',     'brand_new', 5500,  10, 'W-CPU'],
            'MB-MSI-B550M'   => ['MSI B550M PRO-VDH WiFi',                   'MSI',      'Motherboard',   'brand_new', 5000,   8, 'W-MOBO'],
            'RAM-PT-16-D4'   => ['Patriot Viper Steel 16GB (2x8) DDR4 3600', 'Patriot',  'Memory',        'brand_new', 2200,  15, 'W-RAM'],
            'GPU-RTX4060'    => ['Gigabyte GeForce RTX 4060 8GB',            'Gigabyte', 'Graphics Card', 'brand_new', 18500,  6, 'W-GPU'],
            'SSD-KS-NV2-1T'  => ['Kingston NV2 1TB NVMe',                    'Kingston', 'Storage',       'brand_new', 3300,  15, 'W-SSD'],
            'PSU-CORS-CV650' => ['Corsair CV650 650W',                       'Corsair',  'Power Supply',  'brand_new', 3200,   8, 'W-PSU'],
            'CASE-DC-CC560'  => ['DeepCool CC560 Mid-Tower',                 'DeepCool', 'Case',          'brand_new', 2800,   8, 'W-CASE'],

            // High-end build
            'CPU-I7-14700F'  => ['Intel Core i7-14700F',                     'Intel',    'Processor',     'brand_new', 17500,  4, 'W-CPU'],
            'MB-ASUS-B760M'  => ['ASUS PRIME B760M-A WiFi D4',               'ASUS',     'Motherboard',   'brand_new', 8500,   4, 'W-MOBO'],
            'RAM-CORS-32-D4' => ['Corsair Vengeance 32GB (2x16) DDR4 3600',  'Corsair',  'Memory',        'brand_new', 5500,   6, 'W-RAM'],
            'GPU-RTX4070S'   => ['ASUS Dual GeForce RTX 4070 SUPER 12GB',    'ASUS',     'Graphics Card', 'brand_new', 38000,  3, 'W-GPU'],
            'SSD-KS-KC3000'  => ['Kingston KC3000 1TB NVMe Gen4',            'Kingston', 'Storage',       'brand_new', 5500,   6, 'W-SSD'],
            'PSU-SEA-750'    => ['Seasonic Focus GX-750 750W Gold',          'Seasonic', 'Power Supply',  'brand_new', 6500,   4, 'W-PSU'],
            'CASE-DC-CH510'  => ['DeepCool CH510 Mid-Tower',                 'DeepCool', 'Case',          'brand_new', 4200,   4, 'W-CASE'],

            // Pre-owned budget build (trade-in stock)
            'U-CPU-R5-3600'  => ['AMD Ryzen 5 3600 (Pre-owned)',             'AMD',      'Processor',     'pre_owned', 3200,   3, 'W-USED'],
            'U-MB-B450'      => ['MSI B450M PRO-VDH Max (Pre-owned)',        'MSI',      'Motherboard',   'pre_owned', 2200,   3, 'W-USED'],
            'U-RAM-16-D4'    => ['Kingston 16GB (2x8) DDR4 3200 (Pre-owned)','Kingston','Memory',        'pre_owned', 1200,   5, 'W-USED'],
            'U-GPU-1660S'    => ['Gigabyte GTX 1660 Super 6GB (Pre-owned)',  'Gigabyte', 'Graphics Card', 'pre_owned', 5500,   2, 'W-USED'],
            'U-SSD-500'      => ['Kingston 500GB SATA SSD (Pre-owned)',      'Kingston', 'Storage',       'pre_owned', 900,    5, 'W-USED7'],
            'U-PSU-550'      => ['Corsair CV550 550W (Pre-owned)',           'Corsair',  'Power Supply',  'pre_owned', 1200,   3, 'W-USED7'],
            'U-CASE-GEN'     => ['ATX Mid-Tower Case (Pre-owned)',           'Generic',  'Case',          'pre_owned', 600,    4, 'W-USED7'],
        ];

        $bundles = [
            [
                'code' => 'BNDL-SCHOOL',
                'name' => 'School & Office Starter PC',
                'condition' => 'brand_new',
                'description' => 'Ryzen 5 5600G with integrated graphics. Good for school work, browsing, and light editing. Target use: School / Office.',
                'bundle_discount' => 500,
                'policy' => 'W-BNDL',
                'items' => ['CPU-R5-5600G', 'MB-GB-A520M', 'RAM-KF-16-D4', 'SSD-KS-NV2-500', 'PSU-DC-PF450', 'CASE-DC-MX40'],
            ],
            [
                'code' => 'BNDL-GAME1080',
                'name' => '1080p Gaming PC',
                'condition' => 'brand_new',
                'description' => 'Ryzen 5 5600 with RTX 4060 for smooth 1080p gaming. Target use: Gaming.',
                'bundle_discount' => 1500,
                'policy' => 'W-BNDL',
                'items' => ['CPU-R5-5600', 'MB-MSI-B550M', 'RAM-PT-16-D4', 'GPU-RTX4060', 'SSD-KS-NV2-1T', 'PSU-CORS-CV650', 'CASE-DC-CC560'],
            ],
            [
                'code' => 'BNDL-HIGHEND',
                'name' => 'High-End Gaming & Workstation PC',
                'condition' => 'brand_new',
                'description' => 'Core i7-14700F with RTX 4070 SUPER, 32GB RAM, and Gen4 NVMe for heavy gaming and content creation. Target use: Gaming / Workstation.',
                'bundle_discount' => 3000,
                'policy' => 'W-BNDL',
                'items' => ['CPU-I7-14700F', 'MB-ASUS-B760M', 'RAM-CORS-32-D4', 'GPU-RTX4070S', 'SSD-KS-KC3000', 'PSU-SEA-750', 'CASE-DC-CH510'],
            ],
            [
                'code' => 'BNDL-USED',
                'name' => 'Budget Pre-owned Gaming PC',
                'condition' => 'pre_owned',
                'description' => 'Tested trade-in parts: Ryzen 5 3600 with GTX 1660 Super. A cheaper entry to gaming. Target use: Budget Gaming.',
                'bundle_discount' => 500,
                'policy' => 'W-USED',
                'items' => ['U-CPU-R5-3600', 'U-MB-B450', 'U-RAM-16-D4', 'U-GPU-1660S', 'U-SSD-500', 'U-PSU-550', 'U-CASE-GEN'],
            ],
        ];

        DB::transaction(function () use ($policies, $products, $bundles, $stock, $userId) {
            $categoryIds = [];
            $brandIds = [];
            $productIds = [];

            foreach ($products as $sku => [$name, $brandName, $categoryName, $condition, $price, $qty, $policyCode]) {
                $categoryId = $categoryIds[$categoryName] ??= Category::firstOrCreate(['name' => $categoryName])->id;
                $brandId = $brandIds[$brandName] ??= Brand::firstOrCreate(['name' => $brandName])->id;

                $policy = $policies[$policyCode];
                $warranty = Warranty::normalize($policy['value'], $policy['unit']);

                $existing = Product::withTrashed()->where('product_code', $sku)->first();
                if ($existing && $existing->trashed()) {
                    $existing->restore();
                }

                $attrs = [
                    'name' => $name,
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'model' => $sku,
                    'condition' => $condition,
                    'condition_notes' => $condition === 'pre_owned' ? 'Tested trade-in stock' : null,
                    'selling_price' => $price,
                    'low_stock_threshold' => 5,
                    'warranty_terms' => $policy['terms'],
                ] + $warranty;

                if ($existing) {
                    $existing->update($attrs);
                    $product = $existing;
                } else {
                    $product = Product::create($attrs + [
                        'product_code' => $sku,
                        'barcode' => null,
                        'quantity' => 0,
                    ]);
                    if ($qty > 0) {
                        $stock->stockIn($product, $qty, 'Initial stock (DcteBundleWarrantySeeder)', $userId);
                    }
                }

                $productIds[$sku] = $product->id;
            }

            foreach ($bundles as $b) {
                $total = collect($b['items'])->sum(fn ($sku) => $products[$sku][4]);
                $policy = $policies[$b['policy']];
                $warranty = Warranty::normalize($policy['value'], $policy['unit']);

                $bundle = PcBundle::withTrashed()->firstOrNew(['bundle_code' => $b['code']]);
                if ($bundle->trashed()) {
                    $bundle->restore();
                }

                $bundle->fill([
                    'name' => $b['name'],
                    'condition' => $b['condition'],
                    'selling_price' => $total - $b['bundle_discount'],
                    'description' => $b['description'],
                    'warranty_terms' => $policy['terms'],
                    'is_active' => true,
                ] + $warranty);
                $bundle->save();

                PcBundleItem::where('pc_bundle_id', $bundle->id)->delete();
                foreach ($b['items'] as $sku) {
                    PcBundleItem::create([
                        'pc_bundle_id' => $bundle->id,
                        'product_id' => $productIds[$sku],
                        'quantity' => 1,
                    ]);
                }
            }

            // Fill category/condition warranty defaults on any existing products still missing warranty info
            Product::withTrashed()
                ->with('category')
                ->where(fn ($q) => $q->whereNull('warranty_days')->orWhere('warranty_days', '<=', 0))
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $existingProduct) {
                        $defaults = Warranty::defaultForCategory(
                            (string) ($existingProduct->category?->name ?? 'Other'),
                            (string) ($existingProduct->condition ?? 'brand_new')
                        );
                        $existingProduct->update($defaults);
                    }
                });
        });
    }
}
