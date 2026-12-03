<?php
namespace Database\Seeders;

use App\Models\{Brand, Category, Product, ProductSerial, User};
use App\Services\StockService;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $userId = User::value('id');

        $items = [
          // name, category, brand, model, barcode, buy, sell, qty, serial
          ['AMD Ryzen 5 5600','Processor','AMD','Ryzen 5 5600','4710001000011',5200,6500,14,'AMD5600-SN0001'],
          ['Intel Core i5-12400F','Processor','Intel','i5-12400F','4710001000028',6100,7400,9,'INT12400F-SN0001'],
          ['ASUS GeForce RTX 4060','Graphics Card','ASUS','DUAL-RTX4060-O8G','4710001000035',19500,22500,4,'ASU4060-SN0001'],
          ['MSI GeForce RTX 3060','Graphics Card','MSI','RTX 3060 VENTUS 2X 12G','4710001000042',16500,19000,2,'MSI3060-SN0001'],
          ['Kingston Fury 16GB DDR4','Memory','Kingston','KF432C16BB/16','4710001000059',2100,2700,25,'KNG16D4-SN0001'],
          ['Corsair Vengeance 32GB DDR5','Memory','Corsair','CMK32GX5M2B5200C40','4710001000066',6800,8200,0,'COR32D5-SN0001'],
          ['Kingston NV2 1TB SSD','Storage','Kingston','SNV2S/1000G','4710001000073',3400,4200,18,'KNGNV2-SN0001'],
          ['Samsung 990 EVO 1TB SSD','Storage','Samsung','MZ-V9E1T0BW','4710001000080',5300,6400,3,'SAM990-SN0001'],
          ['MSI B550M PRO-VDH','Motherboard','MSI','B550M PRO-VDH','4710001000097',5200,6300,7,'MSIB550-SN0001'],
          ['Corsair CV650 Power Supply','Power Supply','Corsair','CP-9020236-NA','4710001000103',2700,3400,11,'CORCV650-SN0001'],
        ];

        // Recent activity so the dashboard has something to show.
        // item index => [type, units, days ago, reason]. Each product still ends on its qty above.
        $activity = [
            0 => [['out', 3, 5, 'Defective'], ['in', 6, 2, 'Purchase / restock']],
            1 => [['in', 4, 4, 'Trade-in']],
            2 => [['out', 1, 3, 'Damaged / lost']],
            4 => [['in', 10, 6, 'Purchase / restock'], ['out', 2, 1, 'Defective']],
            5 => [['out', 4, 3, 'Defective']],
            7 => [['out', 2, 2, 'Returned to supplier']],
            9 => [['in', 5, 1, 'Purchase / restock']],
        ];

        foreach ($items as $i => [$name,$cat,$brand,$model,$barcode,$buy,$sell,$qty,$serial]) {
            $p = Product::create([
                'product_code'   => sprintf('DCTE-%04d', $i + 1),
                'name'           => $name,
                'category_id'    => Category::firstOrCreate(['name' => $cat])->id,
                'brand_id'       => Brand::firstOrCreate(['name' => $brand])->id,
                'model'          => $model,
                'barcode'        => $barcode,
                'purchase_price' => $buy,
                'selling_price'  => $sell,
                'quantity'       => 0,
                'description'    => "$name - sample inventory item.",
            ]);
            ProductSerial::create(['product_id' => $p->id, 'serial_number' => $serial]);

            // Start from the stock that makes the later movements land on $qty.
            $moves   = $activity[$i] ?? [];
            $added   = collect($moves)->where(0, 'in')->sum(1);
            $removed = collect($moves)->where(0, 'out')->sum(1);
            $stock->stockIn($p, $qty + $removed - $added, 'Initial stock', $userId, now()->subDays(30));

            foreach ($moves as [$type, $units, $daysAgo, $reason]) {
                $at = now()->subDays($daysAgo)->setTime(10, 0);
                $type === 'in'
                    ? $stock->stockIn($p, $units, $reason, $userId, $at)
                    : $stock->stockOut($p, $units, $reason, $userId, $at);
            }
        }
    }
}
