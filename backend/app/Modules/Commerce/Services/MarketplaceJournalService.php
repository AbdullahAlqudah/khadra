<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

class MarketplaceJournalService
{
    public function post(string $type, object $source): void
    {
        $expected = $this->lines($type, $source);
        DB::transaction(function () use ($type, $source, $expected) {
            $entries = DB::table('marketplace_journal_entries');
            $key = ['source_type' => $type, 'source_public_id' => $source->public_id];
            $existing = (clone $entries)->where($key)->lockForUpdate()->first();
            if ($existing !== null) {
                if (!$this->matches($existing, $source, $expected)) {
                    throw new LogicException('Existing marketplace journal entry disagrees with its source.');
                }
                return;
            }
            $entry = $entries->insertGetId([
                ...$key, 'marketplace_order_id' => $source->order_id, 'currency' => $source->currency,
                'occurred_at' => $source->occurred_at, 'posted_at' => now()->utc(),
            ]);
            foreach ($expected as $account => [$debit, $credit]) {
                DB::table('marketplace_journal_lines')->insert([
                    'entry_id' => $entry, 'account_code' => $account, 'debit_minor' => $debit, 'credit_minor' => $credit,
                ]);
            }
        }, 3);
    }

    public function postSource(string $type, int $id): void
    {
        $source = $this->sources($type)->where('source.id', $id)->first();
        if (!$source) {
            throw new LogicException('Marketplace journal source is missing or finalization is incomplete.');
        }
        $this->post($type, $source);
    }

    public function reconcile(bool $apply = false): array
    {
        $types = ['capture', 'refund', 'settlement'];
        $totals = [
            'matched' => 0, 'missing' => 0, 'mismatched' => 0, 'posted' => 0,
            'orphaned' => DB::table('marketplace_journal_entries')->whereNotIn('source_type', $types)->count(),
        ];
        foreach ($types as $type) {
            $sources = $this->sources($type);
            $totals['orphaned'] += DB::table('marketplace_journal_entries as j')->where('j.source_type', $type)
                ->whereNotExists((clone $sources)->whereColumn('source.public_id', 'j.source_public_id'))
                ->count();
            $sources->chunkById(100, function ($rows) use ($type, $apply, &$totals) {
                foreach ($rows as $source) {
                    $entry = DB::table('marketplace_journal_entries')->where('source_type', $type)
                        ->where('source_public_id', $source->public_id)->first();
                    try {
                        $expected = $this->lines($type, $source);
                    } catch (LogicException) {
                        $totals['mismatched']++;
                        continue;
                    }
                    if ($entry) {
                        $totals[$this->matches($entry, $source, $expected) ? 'matched' : 'mismatched']++;
                    } elseif ($apply) {
                        DB::transaction(function () use ($type, $source) {
                            DB::table('marketplace_orders')->where('id', $source->order_id)->lockForUpdate()->first();
                            $this->postSource($type, $source->id);
                        }, 3);
                        $totals['posted']++;
                    } else {
                        $totals['missing']++;
                    }
                }
            }, 'source.id', 'id');
        }

        return $totals;
    }

    public function entries(?string $order): array
    {
        $page = DB::table('marketplace_journal_entries as entry')
            ->join('marketplace_orders as o', 'o.id', '=', 'entry.marketplace_order_id')
            ->when($order, fn (Builder $query) => $query->where('o.public_id', $order))
            ->orderByDesc('entry.id')->paginate(20, [
                'entry.id', 'o.public_id as order_public_id', 'entry.source_type', 'entry.source_public_id',
                'entry.currency', 'entry.occurred_at', 'entry.posted_at',
            ]);
        $lines = DB::table('marketplace_journal_lines as line')
            ->join('marketplace_journal_accounts as account', 'account.code', '=', 'line.account_code')
            ->whereIn('line.entry_id', $page->getCollection()->pluck('id')->all())->orderBy('line.id')
            ->get(['line.entry_id', 'line.account_code', 'line.debit_minor', 'line.credit_minor', 'account.name_ar', 'account.name_en'])
            ->groupBy('entry_id');
        $items = $page->getCollection()->map(function (object $entry) use ($lines) {
            $entry->lines = $lines->get($entry->id, collect())->each(function (object $line) { unset($line->entry_id); });
            unset($entry->id);

            return $entry;
        });

        return ['items' => $items, 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]];
    }

    private function sources(string $type): Builder
    {
        return match ($type) {
            'capture' => DB::table('marketplace_payment_attempts as source')
                ->join('marketplace_orders as o', 'o.id', '=', 'source.marketplace_order_id')
                ->join('currencies as currency', 'currency.id', '=', 'o.currency_id')
                ->where('source.provider', 'sandbox')->where('source.status', 'captured')
                ->select('source.id', 'source.public_id', 'source.marketplace_order_id as order_id',
                    'source.currency', 'source.amount_minor', 'source.captured_at as occurred_at',
                    'o.total_minor as expected_amount', 'currency.code as expected_currency'),
            'refund' => DB::table('marketplace_returns as source')
                ->join('marketplace_payment_attempts as payment', 'payment.id', '=', 'source.payment_attempt_id')
                ->join('marketplace_order_lines as line', 'line.id', '=', 'source.marketplace_order_line_id')
                ->where('payment.provider', 'sandbox')->where('source.status', 'refunded')
                ->select('source.id', 'source.public_id', 'line.marketplace_order_id as order_id',
                    'source.currency', 'source.refund_minor as amount_minor', 'source.decided_at as occurred_at',
                    'payment.currency as expected_currency', 'payment.marketplace_order_id as payment_order_id',
                    'payment.status as payment_status')
                ->selectRaw('line.unit_price_minor * source.quantity AS expected_amount'),
            'settlement' => DB::table('marketplace_settlements as source')
                ->join('marketplace_payment_attempts as payment', 'payment.id', '=', 'source.payment_attempt_id')
                ->join('marketplace_shipments as shipment', 'shipment.id', '=', 'source.marketplace_shipment_id')
                ->where('payment.provider', 'sandbox')
                ->select('source.id', 'source.public_id', 'shipment.marketplace_order_id as order_id',
                    'source.currency', 'source.commission_minor', 'source.net_minor', 'source.recorded_at as occurred_at',
                    'payment.currency as expected_currency', 'payment.marketplace_order_id as payment_order_id',
                    'payment.status as payment_status', 'source.gross_minor', 'source.refund_minor'),
        };
    }

    private function lines(string $type, object $source): array
    {
        $amount = (int) ($source->amount_minor ?? 0);
        $commission = (int) ($source->commission_minor ?? 0);
        $net = (int) ($source->net_minor ?? 0);
        if (!$source->occurred_at || !preg_match('/\A[A-Z]{3}\z/', (string) $source->currency)
            || $source->currency !== $source->expected_currency
            || ($type !== 'settlement' && ($amount < 1 || $amount !== (int) $source->expected_amount))
            || ($type !== 'capture' && ((int) $source->order_id !== (int) $source->payment_order_id || $source->payment_status !== 'captured'))
            || ($type === 'settlement' && ($commission < 0 || $net < 0
                || (int) $source->gross_minor !== (int) $source->refund_minor + $commission + $net))) {
            throw new LogicException('Invalid marketplace journal source amount, currency or timestamp.');
        }
        $lines = match ($type) {
            'capture' => ['sandbox_clearing' => [$amount, 0], 'unsettled_proceeds' => [0, $amount]],
            'refund' => ['unsettled_proceeds' => [$amount, 0], 'sandbox_clearing' => [0, $amount]],
            'settlement' => ['unsettled_proceeds' => [$net + $commission, 0], 'seller_payable' => [0, $net], 'commission_income' => [0, $commission]],
        };
        $lines = array_filter(
            $lines,
            fn (array $amounts) => array_sum($amounts) > 0
        );

        // A fully refunded settlement may legitimately
        // have no remaining proceeds to distribute.
        $zeroSettlement = $type === 'settlement'
            && $net === 0
            && $commission === 0
            && (int) $source->gross_minor === (int) $source->refund_minor;

        if (!$zeroSettlement && !app(CommerceIntegrityRules::class)->journalBalanced(
            array_column($lines, 0),
            array_column($lines, 1)
        )) {
            throw new LogicException(
                'Marketplace journal debits and credits are unbalanced.'
            );
        }

        ksort($lines);

        return $lines;
    }

    private function matches(object $entry, object $source, array $expected): bool
    {
        $actual = DB::table('marketplace_journal_lines')->where('entry_id', $entry->id)
            ->orderBy('account_code')->get()->mapWithKeys(fn (object $line) =>
                [$line->account_code => [(int) $line->debit_minor, (int) $line->credit_minor]])->all();

        return (int) $entry->marketplace_order_id === (int) $source->order_id
            && $entry->currency === $source->currency && $entry->occurred_at === $source->occurred_at && $actual === $expected;
    }
}
