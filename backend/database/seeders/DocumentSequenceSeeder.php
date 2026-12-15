<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DocumentSequenceSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            'customer' => 'CUS-',
            'partner' => 'PAR-',
            'employee' => 'EMP-',
            'order' => 'ORD-',
            'invoice' => 'INV-',
            'purchase_order' => 'PO-',
            'goods_receipt' => 'GRN-',
            'quotation' => 'QUO-',
            'project' => 'PRJ-',
            'service_request' => 'SRV-',
            'appointment' => 'APT-',
            'payment' => 'PAY-',
            'refund' => 'REF-',
            'stock_transfer' => 'STF-',
            'material_issue' => 'MIS-',
            'material_return' => 'MRT-',
            'consultation' => 'CON-',
            'support_ticket' => 'TKT-',
            'contract' => 'CTR-',
            'subscription' => 'SUB-',
            'verification_request' => 'VER-',
            'approval_request' => 'APR-',
            'delivery' => 'DLV-',
            'expense' => 'EXP-',
            'journal_entry' => 'JRN-',
        ];

        foreach ($sequences as $type => $prefix) {
            DB::table('document_sequences')->insertOrIgnore([
                'sequence_key' => "{$type}:global",
                'document_type' => $type,
                'organization_id' => null,
                'period_key' => 'global',
                'prefix' => $prefix,
                'last_number' => 0,
                'padding' => 6,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}