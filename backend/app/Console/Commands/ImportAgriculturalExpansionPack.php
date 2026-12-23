<?php

namespace App\Console\Commands;

use App\Modules\Agriculture\Services\AgriculturalExpansionPack;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportAgriculturalExpansionPack extends Command
{
    protected $signature = 'khadra:agricultural-expansion {--apply : Add drafts only} {--result= : Local JSON summary path}';
    protected $description = 'Preview or safely import new scientific plant and host-linked health condition drafts';

    public function handle(AgriculturalExpansionPack $service): int
    {
        $db = DB::connection();
        $expected = match (app()->environment()) {
            'testing' => 'khadra_testing_wamp_20261216_141205',
            'local' => 'khadra_recovered_20261214_152817',
            default => null,
        };
        $actual = $db->selectOne('SELECT DATABASE() AS db, @@port AS port');
        if (!$expected || config('database.default') !== 'mysql' || $db->getConfig('host') !== '127.0.0.1'
            || (string) $db->getConfig('port') !== '3307' || !empty($db->getConfig('url'))
            || $actual->db !== $expected || (string) $actual->port !== '3307' || $db->getDatabaseName() !== $expected) {
            $this->error('Unsafe database configuration.');
            return self::FAILURE;
        }
        $result = $this->option('apply') ? $service->apply() : $service->report();
        $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if ($path = $this->option('result')) {
            if (file_put_contents($path, $json) === false) {
                $this->error('Unable to write result summary.');
                return self::FAILURE;
            }
        }
        $this->line($json);
        return self::SUCCESS;
    }
}
