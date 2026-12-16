<?php

namespace Tests\Feature\Commerce;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

class StockConcurrencyTest extends TestCase
{
    use CreatesBusinessTestData;

    public function test_two_workers_cannot_hold_the_same_last_unit(): void
    {
        $this->assertSame('khadra_testing_wamp_20261216_141205', DB::selectOne('SELECT DATABASE() AS name')->name);
        $fixture = DB::transaction(function () {
            $token = strtolower((string) Str::ulid());
            $public = fn () => (string) Str::ulid();
            $organization = $this->createTestOrganization();
            $actor = $this->createTestUser();
            $names = ['name_ar' => 'اختبار', 'name_en' => 'Concurrency test'];
            $category = DB::table('product_categories')->insertGetId(['public_id' => $public(), 'slug' => $token, ...$names]);
            $product = DB::table('products')->insertGetId([
                'public_id' => $public(), 'product_category_id' => $category, 'slug' => $token, ...$names,
            ]);
            $unit = DB::table('units')->insertGetId(['code' => $token, 'symbol' => 'pc', 'dimension' => 'count', ...$names]);
            $variant = DB::table('product_variants')->insertGetId([
                'public_id' => $public(), 'product_id' => $product, 'unit_id' => $unit, 'sku' => $token, ...$names,
            ]);
            $warehouse = DB::table('warehouses')->insertGetId([
                'public_id' => $public(), 'organization_id' => $organization->id, 'code' => 'main', ...$names,
            ]);
            $item = DB::table('inventory_items')->insertGetId([
                'public_id' => $public(), 'organization_id' => $organization->id, 'product_variant_id' => $variant,
            ]);
            $balance = DB::table('stock_balances')->insertGetId([
                'organization_id' => $organization->id, 'warehouse_id' => $warehouse, 'inventory_item_id' => $item,
            ]);
            app(StockService::class)->adjust($organization->id, $balance, 1000, 'opening', 'Opening count', $actor->id);

            return [
                'stock_balances' => $balance, 'inventory_items' => $item, 'warehouses' => $warehouse,
                'product_variants' => $variant, 'units' => $unit, 'products' => $product,
                'product_categories' => $category, 'organizations' => $organization->id, 'users' => $actor->id,
            ];
        });

        $workers = [];
        $balance = $fixture['stock_balances'];
        try {
            DB::beginTransaction();
            DB::table('stock_balances')->where('id', $balance)->lockForUpdate()->first();
            foreach (['buyer-1', 'buyer-2'] as $buyer) {
                $worker = new Process([
                    PHP_BINARY, base_path('tests/Support/stock-reservation-worker.php'),
                    (string) $fixture['organizations'], (string) $balance, $buyer,
                ], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'khadra_testing_wamp_20261216_141205'], timeout: 15);
                $workers[] = $worker;
                $worker->start();
            }
            foreach ($workers as $worker) {
                $ready = $worker->waitUntil(fn (string $type, string $output) => str_contains($output, 'ready'));
                $this->assertTrue($ready, $worker->getErrorOutput().$worker->getOutput());
            }
            DB::commit();

            $results = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $results[] = trim(str_replace('ready', '', $worker->getOutput()));
            }
            $this->assertEqualsCanonicalizing(['held', 'insufficient'], $results);
            $this->assertDatabaseHas('stock_balances', ['id' => $balance, 'on_hand_milli' => 1000, 'reserved_milli' => 1000]);
            $this->assertSame(1, DB::table('stock_reservations')->where('stock_balance_id', $balance)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(0);
                }
            }
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            DB::transaction(function () use ($balance, $fixture) {
                DB::table('stock_movements')->where('stock_balance_id', $balance)->delete();
                DB::table('stock_reservations')->where('stock_balance_id', $balance)->delete();
                foreach ($fixture as $table => $id) {
                    DB::table($table)->where('id', $id)->delete();
                }
            });
        }
    }
}
