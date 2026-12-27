<?php

namespace App\Console\Commands;

use App\Services\RiskAnalyticsService;
use App\Services\RuangSekolahStore;
use Illuminate\Console\Command;

class TrainRiskModelCommand extends Command
{
    protected $signature = 'ruangsekolah:train-risk-model {--seed=42 : Seed tetap untuk stratified split dan Random Forest}';

    protected $description = 'Melatih dan mengevaluasi model Random Forest (Rubix ML) terhadap Fuzzy Mamdani menggunakan data latih berlabel guru';

    public function handle(RuangSekolahStore $store, RiskAnalyticsService $analytics): int
    {
        $data = $store->read();
        $labeled = $data['labeled_training_data'] ?? [];
        $seed = (int) $this->option('seed');

        $result = $analytics->trainAndEvaluateRandomForest($labeled, $seed);

        if (!$result['trained']) {
            $s = $result['summary'];
            $this->warn($result['reason']);
            $this->line(sprintf(
                'Data Latih Saat Ini: %d/%d (Rendah %d/%d, Sedang %d/%d, Tinggi %d/%d)',
                $s['total'],
                $s['min_total'],
                $s['counts']['Rendah'],
                $s['min_per_class'],
                $s['counts']['Sedang'],
                $s['min_per_class'],
                $s['counts']['Tinggi'],
                $s['min_per_class']
            ));
            return self::SUCCESS;
        }

        $meta = $result['meta'];
        $rf = $meta['rf_metrics'];
        $fz = $meta['fuzzy_metrics'];

        $this->info('=== Evaluasi Stratified 80/20 (Data Uji: ' . $meta['test_size'] . ' sampel) ===');
        $rows = [];
        foreach (RiskAnalyticsService::CLASSES as $cls) {
            $rows[] = [
                $cls,
                $rf['per_class'][$cls]['precision'],
                $rf['per_class'][$cls]['recall'],
                $rf['per_class'][$cls]['f1'],
                $fz['per_class'][$cls]['f1'],
                $rf['per_class'][$cls]['support'],
            ];
        }
        $this->table(['Kelas', 'RF Precision', 'RF Recall', 'RF F1', 'Fuzzy F1', 'Support'], $rows);

        $this->line("Macro F1 Random Forest : {$rf['macro_f1']}");
        $this->line("Macro F1 Fuzzy Mamdani : {$fz['macro_f1']}");
        $this->line('Confusion Matrix RF    : ' . json_encode($rf['confusion_matrix']));

        if ($result['activated']) {
            $this->info("STATUS: {$result['reason']} (Versi: {$meta['model_version']})");
        } else {
            $this->warn("STATUS: {$result['reason']}");
        }

        return self::SUCCESS;
    }
}
