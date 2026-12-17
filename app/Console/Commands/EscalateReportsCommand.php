<?php

namespace App\Console\Commands;

use App\Services\RuangSekolahStore;
use Illuminate\Console\Command;

class EscalateReportsCommand extends Command
{
    protected $signature = 'ruangsekolah:escalate {--force : Eskalasi paksa seluruh antrean pending melewati 48 jam}';

    protected $description = 'Meneruskan otomatis laporan risiko akademik yang belum ditinjau guru melebihi 48 jam';

    public function handle(RuangSekolahStore $store): int
    {
        $force = (bool) $this->option('force');
        $count = $store->runEscalation($force);

        if ($count > 0) {
            $this->info("Berhasil meneruskan otomatis {$count} laporan yang melampaui 48 jam.");
        } else {
            $this->line('Tidak ada laporan pending yang melampaui batas waktu 48 jam.');
        }

        return self::SUCCESS;
    }
}
