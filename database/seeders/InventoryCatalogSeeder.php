<?php

namespace Database\Seeders;

use App\Actions\SaveInventoryItem;
use App\Actions\StockLedger;
use App\Models\AuditLog;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventoryCatalogSeeder extends Seeder
{
    protected const DEMO = false;

    public function run(): void
    {
        $demo = static::DEMO;
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException($demo
                ? 'Data demo hanya untuk lingkungan local/testing.'
                : 'Katalog contoh hanya untuk lingkungan local/testing.');
        }
        $actor = User::query()->whereIn('role', ['owner', 'admin'])->orderBy('id')->first();
        if (! $actor) {
            throw new \RuntimeException('Buat akun owner/admin terlebih dahulu melalui workshop:create-user.');
        }

        // Initial stock and prices are fictitious.
        $rows = [
            ['OLI-001', 'Oli mesin 10W-30 0,8 L', 'Pelumas', '28000.00', '35000.00', 24, 5, 'botol', true, 'AHM Oil', 'Rak A-01'],
            ['OLI-002', 'Oli gardan 120 ml', 'Pelumas', '10000.00', '15000.00', 3, 5, 'botol', true, 'Yamalube', 'Rak A-02'],
            ['REM-001', 'Kampas rem depan skutik', 'Pengereman', '35000.00', '50000.00', 8, 3, 'set', true, 'Federal Parts', 'Rak B-01'],
            ['REM-002', 'Kampas rem belakang tromol', 'Pengereman', '30000.00', '45000.00', 0, 3, 'set', true, 'Federal Parts', 'Rak B-02'],
            ['CVT-001', 'V-belt skutik 125 cc', 'CVT', '85000.00', '110000.00', 5, 2, 'pcs', true, 'Bando', 'Rak C-01'],
            ['CVT-002', 'Roller CVT 12 gram', 'CVT', '32000.00', '45000.00', 2, 3, 'set', true, 'Daytona', 'Rak C-02'],
            ['LIS-001', 'Busi motor standar', 'Kelistrikan', '16000.00', '25000.00', 15, 5, 'pcs', true, 'NGK', 'Rak D-01'],
            ['LIS-002', 'Lampu depan halogen', 'Kelistrikan', '20000.00', '30000.00', 0, 2, 'pcs', true, 'Osram', 'Rak D-02'],
            ['FIL-001', 'Filter udara skutik', 'Filter', '25000.00', '40000.00', 7, 3, 'pcs', true, 'Federal Parts', 'Rak E-01'],
            ['FIL-002', 'Filter oli motor', 'Filter', '12000.00', '20000.00', 1, 2, 'pcs', true, 'Sakura', 'Rak E-02'],
            ['BAN-001', 'Ban tubeless 80/90-14', 'Ban', '160000.00', '200000.00', 4, 2, 'pcs', true, 'IRC', 'Rak Ban-01'],
            ['BAN-002', 'Ban dalam 70/90-17', 'Ban', '22000.00', '35000.00', 6, 2, 'pcs', false, 'IRC', 'Rak Ban-02'],
        ];
        $label = $demo ? '[DEMO] ' : '';
        $created = DB::transaction(function () use ($actor, $rows, $demo, $label): int {
            $count = 0;
            foreach ($rows as [$code, $name, $group, $buy, $sell, $stock, $minimum, $unit, $active, $brand, $location]) {
                $sku = $demo ? 'DEMO-'.$code : $code;
                if (InventoryItem::withTrashed()->where('sku', $sku)->exists()) {
                    continue;
                }
                $category = InventoryCategory::firstOrCreate(['name' => $label.$group]);
                if ($category->wasRecentlyCreated) {
                    $audit = AuditLog::create(['actor_id' => $actor->id, 'action' => 'inventory_category.created', 'entity_type' => InventoryCategory::class, 'entity_id' => $category->id, 'context' => ['name' => $category->name, 'demo' => true]]);
                    if (! $audit->exists) {
                        throw new \RuntimeException('Audit gagal disimpan.');
                    }
                }
                $item = app(SaveInventoryItem::class)->save($actor, [
                    'sku' => $sku, 'name' => $label.$name, 'category_id' => $category->id,
                    'brand' => $demo ? 'Demo' : $brand, 'purchase_price' => $buy, 'selling_price' => $sell,
                    'minimum_stock' => $minimum, 'unit' => $unit, 'supplier' => $demo ? 'Pemasok demo' : null,
                    'storage_location' => $demo ? 'Rak demo' : $location, 'is_active' => $active,
                ]);
                if ($stock > 0) {
                    app(StockLedger::class)->move($actor, $item, $stock, 'in', $demo ? 'Stok awal data dummy untuk pengujian' : 'Stok awal katalog contoh');
                }
                $count++;
            }

            return $count;
        });
        $kind = $demo ? 'demo' : 'katalog';
        $this->command->info($created.' barang '.$kind.' baru ditambahkan; data yang sudah ada dipertahankan.');
    }
}
