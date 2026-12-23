<?php

namespace App\Console\Commands;

use App\Modules\Agriculture\Services\KnowledgePackService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportKnowledgePack extends Command
{
    protected $signature = 'khadra:knowledge-pack {--apply : Insert new draft records} {--result= : Local JSON result path}';
    protected $description = 'Preview or import the curated MEGA49 knowledge pack without overwriting existing records';

    public function handle(KnowledgePackService $service): int
    {
        $database = DB::connection();
        $actual = $database->selectOne('SELECT DATABASE() AS db, @@port AS port');
        $expected = match (app()->environment()) {
            'local' => 'khadra_recovered_20261214_152817',
            'testing' => 'khadra_testing_wamp_20261216_141205',
            default => null,
        };

        if (!$expected || config('database.default') !== 'mysql'
            || $database->getConfig('host') !== '127.0.0.1' || !empty($database->getConfig('url'))
            || (string) $database->getConfig('port') !== '3307' || $database->getDatabaseName() !== $expected
            || $actual->db !== $expected || (string) $actual->port !== '3307') {
            $this->error('Unsafe database connection.');
            return self::FAILURE;
        }

        $pack = $service->load();
        $result = $this->option('apply') ? $service->apply($pack) : $service->report($pack);
        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if ($path = $this->option('result')) {
            if (file_put_contents($path, $json) === false) {
                $this->error('Unable to write result file.');
                return self::FAILURE;
            }
        }
        $this->line($json);
        return self::SUCCESS;
    }
}
