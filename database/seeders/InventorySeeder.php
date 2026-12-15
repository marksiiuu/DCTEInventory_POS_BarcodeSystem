<?php

namespace Database\Seeders;

use App\Models\{Brand, Category, Product, ProductBarcode, StockMovement, User};
use App\Services\StockService;
use App\Support\Warranty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

class InventorySeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $path = database_path('seeders/data/dcte-products.json');
        $items = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $userId = User::value('id');

        DB::transaction(function () use ($items, $stock, $userId) {
            if (DB::table('sale_items')->count() === 0) {
                ProductBarcode::query()->delete();
                StockMovement::query()->delete();
                Product::withTrashed()->forceDelete();
                Category::query()->delete();
                Brand::query()->delete();
            }

            $seededAt = now()->subDays(7);
            $categoryIds = [];
            $brandIds = [];

            foreach ($items as $index => $row) {
                $specs = is_array($row['specs'] ?? null) ? $row['specs'] : [];
                $categoryName = $this->resolveCategory($row['cat'] ?? '', $row['label'] ?? '');
                $brandName = $this->resolveBrand($row['name'] ?? '', $specs);
                $model = $this->resolveModel($row['name'] ?? '', $specs);

                $relImg = ltrim((string) ($row['img'] ?? ''), '/');
                $imagePath = ($relImg !== '' && Storage::disk('public')->exists($relImg)) ? $relImg : null;

                $rawCondition = strtolower(trim((string) ($row['condition'] ?? 'new')));
                $condition = in_array($rawCondition, ['used', 'pre_owned', 'pre-owned', 'trade_in', 'trade-in', 'secondhand'], true)
                    ? 'pre_owned'
                    : 'brand_new';

                $categoryId = $categoryIds[$categoryName]
                    ??= Category::firstOrCreate(['name' => $categoryName])->id;
                $brandId = $brandIds[$brandName]
                    ??= Brand::firstOrCreate(['name' => $brandName])->id;

                $warranty = Warranty::defaultForCategory($categoryName, $condition);

                $product = Product::create([
                    'product_code'        => sprintf('DCTE-%04d', $index + 1),
                    'name'                => trim((string) $row['name']),
                    'category_id'         => $categoryId,
                    'brand_id'            => $brandId,
                    'model'               => $model,
                    'condition'           => $condition,
                    'barcode'             => null,
                    'image_path'          => $imagePath,
                    'selling_price'       => (float) ($row['price'] ?? 0),
                    'quantity'            => 0,
                    'low_stock_threshold' => 5,
                    'description'         => $this->buildDescription($row, $specs),
                ] + $warranty);

                $qty = max(0, (int) ($row['stock'] ?? 0));
                if ($qty > 0) {
                    $stock->stockIn($product, $qty, 'Initial stock', $userId, $seededAt);
                }
            }
        });
    }

    private function resolveCategory(string $cat, string $label): string
    {
        $catLow = strtolower(trim($cat));
        $labelLow = strtolower(trim($label));

        if (str_contains($labelLow, 'gaming chair')) {
            return 'Gaming Chair';
        }
        if (str_contains($labelLow, 'fan')) {
            return 'Cooling & Fans';
        }
        if (str_contains($labelLow, 'motherboard')) {
            return 'Motherboard';
        }
        if (str_contains($labelLow, 'router')) {
            return 'Networking';
        }
        if (str_contains($labelLow, 'headset') || str_contains($labelLow, 'speaker') || str_contains($labelLow, 'keyboard') || str_contains($labelLow, 'mouse')) {
            return 'Peripherals';
        }

        return match ($catLow) {
            'gpu'                     => 'Graphics Card',
            'cpu'                     => 'Processor',
            'mobo'                    => 'Motherboard',
            'ram'                     => 'Memory (RAM)',
            'storage'                 => 'Storage',
            'psu'                     => 'Power Supply',
            'cooler'                  => 'Cooling & Fans',
            'case'                    => 'PC Case',
            'monitor'                 => 'Monitor',
            'peripheral', 'peripherals', 'accessory' => 'Peripherals',
            'electric-standing-table' => 'Standing Desk',
            'bundle'                  => 'Peripherals & Bundles',
            default                   => 'Other',
        };
    }

    private function resolveBrand(string $name, array $specs): string
    {
        $rawSpec = trim((string) (
            $specs['brand']
            ?? $specs['Brand']
            ?? $specs['case_brand']
            ?? $specs['manufacturer']
            ?? $specs['branding']
            ?? ''
        ));

        $aliases = [
            'gigabyte aorus' => 'AORUS',
            'aorus' => 'AORUS',
            'auros' => 'AORUS',
            'asus rog' => 'ASUS ROG',
            'rog' => 'ASUS ROG',
            'colorful igame' => 'Colorful',
            'colorful' => 'Colorful',
            'zotac gaming' => 'ZOTAC',
            'zota gaming' => 'ZOTAC',
            'zotac' => 'ZOTAC',
            'darkflash' => 'darkFlash',
            '1st player' => '1stPlayer',
            '1stplayer' => '1stPlayer',
            'lianli' => 'Lian Li',
            'lian li' => 'Lian Li',
            'n-vision' => 'N-Vision',
            'nvision' => 'N-Vision',
            't-force' => 'T-Force',
            't.force' => 'T-Force',
            'patriot viper' => 'Patriot',
            'viper' => 'Patriot',
            'patriot' => 'Patriot',
            'acer predator' => 'Acer Predator',
            'predator' => 'Acer Predator',
            'team elite' => 'Team Elite',
            'teamgroup' => 'TEAMGROUP',
            'ttracing' => 'TTRacing',
            'tr racing' => 'TTRacing',
            'jungle leopard' => 'Jungle Leopard',
            'thermal grizzly' => 'Thermal Grizzly',
            'powercolor' => 'PowerColor',
            'gigabyte' => 'GIGABYTE',
            'biostar' => 'BIOSTAR',
            'arctic' => 'Arctic',
            'thermalright' => 'Thermalright',
            'deepcool' => 'DeepCool',
            'tecware' => 'Tecware',
            'coolman' => 'Coolman',
            'keytech' => 'Keytech',
            'inplay' => 'Inplay',
            'cougar' => 'Cougar',
            'esgaming' => 'ESGaming',
            'supervision' => 'Supervision',
            'omnia' => 'Omnia',
            'acer' => 'Acer',
            'msi' => 'MSI',
            'asus' => 'ASUS',
            'xfx' => 'XFX',
            'sama' => 'SAMA',
            'ocypus' => 'Ocypus',
            'cvs' => 'CVS',
            'faspeed' => 'Faspeed',
            'redmi' => 'Redmi',
            'lexar' => 'Lexar',
            'biwin' => 'Biwin',
            'pny' => 'PNY',
            'redragon' => 'Redragon',
            'tapo' => 'Tapo',
            'gamdias' => 'Gamdias',
            'kingston' => 'Kingston',
            'logitech' => 'Logitech',
            'xpg' => 'XPG',
            'viewpoint' => 'Viewpoint',
            'aoc' => 'AOC',
            'ryzen' => 'AMD',
            'amd' => 'AMD',
            'apacer' => 'Apacer',
            'simorchip' => 'Simorchip',
            'edifier' => 'Edifier',
        ];

        $specLow = strtolower($rawSpec);
        if ($specLow !== '' && isset($aliases[$specLow])) {
            return $aliases[$specLow];
        }

        $haystack = strtolower(trim($name . ' ' . $rawSpec));
        foreach ($aliases as $needle => $canonical) {
            if (str_contains($haystack, $needle)) {
                return $canonical;
            }
        }

        return $rawSpec !== '' ? $rawSpec : 'Generic';
    }

    private function resolveModel(string $name, array $specs): string
    {
        $model = trim((string) ($specs['model'] ?? $specs['Model'] ?? $specs['gpu_model'] ?? ''));
        if ($model !== '') {
            return Str::limit($model, 100, '');
        }

        return Str::limit(trim($name), 100, '');
    }

    private function buildDescription(array $row, array $specs): string
    {
        $parts = [];
        if (! empty($row['label'])) {
            $parts[] = trim((string) $row['label']);
        }
        if (! empty($row['condition'])) {
            $parts[] = 'Condition: ' . ucfirst(trim((string) $row['condition']));
        }
        foreach ($specs as $k => $v) {
            if (is_scalar($v) && trim((string) $v) !== '' && count($parts) < 8) {
                $label = Str::headline((string) $k);
                $parts[] = "{$label}: " . trim((string) $v);
            }
        }

        return implode(' · ', $parts);
    }
}
