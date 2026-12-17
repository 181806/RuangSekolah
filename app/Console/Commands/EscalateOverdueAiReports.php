<?php

namespace App\Console\Commands;

use App\Services\RuangSekolahStore;
use Illuminate\Console\Command;

class EscalateOverdueAiReports extends Command
{
    protected $signature = 'ruangsekolah:escalate';
    protected $description = 'Mengeskalasi otomatis laporan analisis AI yang melewati batas 48 jam tanpa verifikasi guru';

    public function handle(RuangSekolahStore $store): int
    {
        $count = $store->escalateExpiredAnalyses();
        $this->info("Selesai memeriksa antrean 48 jam. Laporan dieskalasi: {$count}");

        return self::SUCCESS;
    }
}
