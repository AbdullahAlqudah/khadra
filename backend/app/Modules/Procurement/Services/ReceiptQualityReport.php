<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;

final class ReceiptQualityReport
{
    public function __construct(
        private ReceiptQualityPolicy $policy
    ) {}

    public function inspect(): array
    {
        $counts = [
            'fully_accepted' => 0,
            'partially_accepted' => 0,
            'fully_rejected' => 0,
            'invalid' => 0,
        ];

        DB::table('goods_receipt_lines as l')
            ->join(
                'goods_receipts as r',
                'r.id',
                '=',
                'l.goods_receipt_id'
            )
            ->where('r.status', 'posted')
            ->select([
                'l.id',
                'l.received_milli',
                'l.accepted_milli',
                'l.rejected_milli',
            ])
            ->chunkById(
                500,
                function ($rows) use (&$counts) {
                    foreach ($rows as $row) {
                        $classification = $this->policy->classify(
                            (int) $row->received_milli,
                            (int) $row->accepted_milli,
                            (int) $row->rejected_milli
                        );

                        $counts[$classification]++;
                    }
                },
                'l.id',
                'id'
            );

        $total = array_sum($counts);

        $valid = $total - $counts['invalid'];

        $affected = $counts['partially_accepted']
            + $counts['fully_rejected'];

        return [
            'healthy' => $counts['invalid'] === 0,
            'basis' => 'receipt_line_count',
            'total_lines' => $total,
            'valid_lines' => $valid,
            'counts' => $counts,

            'fully_accepted_line_rate' =>
                $this->policy->percentage(
                    $counts['fully_accepted'],
                    $valid
                ),

            'rejection_affected_line_rate' =>
                $this->policy->percentage(
                    $affected,
                    $valid
                ),

            'quantity_weighted_rate_available' => false,

            'checked_at' => now('UTC')->toISOString(),
        ];
    }
}