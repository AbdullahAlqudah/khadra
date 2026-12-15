<?php

namespace App\Console\Commands;

use App\Modules\Inventory\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireStockReservations extends Command
{
    protected $signature = 'khadra:expire-stock-reservations';

    protected $description = 'Release stock reserved by expired holds';

    public function handle(StockService $stock): int
    {
        $expired = DB::table('stock_reservations as r')
            ->join('stock_balances as b', 'b.id', '=', 'r.stock_balance_id')
            ->where('r.status', 'held')
            ->where('r.expires_at', '<=', now()->utc()->toDateTimeString())
            ->orderBy('r.expires_at')->orderBy('r.id')
            ->limit(500)
            ->get(['r.public_id', 'r.stock_balance_id', 'b.organization_id']);

        foreach ($expired as $reservation) {
            $stock->expire($reservation->organization_id, $reservation->stock_balance_id, $reservation->public_id);
        }

        return self::SUCCESS;
    }
}
