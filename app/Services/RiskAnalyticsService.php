<?php

namespace App\Services;

use Carbon\Carbon;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Classifiers\RandomForest;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\Persisters\Filesystem;
use Rubix\ML\PersistentModel;

class RiskAnalyticsService
{
    public const CLASSES = ['Rendah', 'Sedang', 'Tinggi'];
    public const MIN_TOTAL_SAMPLES = 300;
    public const MIN_PER_CLASS = 50;
    public const FUZZY_VERSION = 'fuzzy-mamdani-v1.0';
    public const RF_SEED = 42;

    private string $modelPath;
    private string $metaPath;
    private ?PersistentModel $loadedModel = null;
    private ?array $cachedMeta = null;

    public function __construct(?string $modelPath = null, ?string $metaPath = null)
    {
        $this->modelPath = $modelPath ?? storage_path('app/models/risk_rf.rbx');
        $this->metaPath = $metaPath ?? storage_path('app/models/risk_model_meta.json');
    }

    /**
     * Evaluasi risiko akademik siswa (skala input 0–100).
     * Jika ada salah satu input kosong (null), kembalikan status "Data belum cukup" tanpa mengarang angka.
     */
    public function evaluate(?float $avgScore, ?float $attendanceRate, ?float $participationScore): array
    {
        $modeInfo = $this->getActiveModeInfo();

        if ($avgScore === null || $attendanceRate === null || $participationScore === null) {
            return [
                'insufficient_data' => true,
                'risk_level' => 'Data belum cukup',
                'risk_badge' => 'slate',
                'score' => null,
                'probability' => null,
                'probabilities' => null,
                'recommendation' => 'Lengkapi data nilai akademik, kehadiran, dan partisipasi siswa terlebih dahulu untuk menghitung risiko.',
                'method' => $modeInfo['method'],
                'model_version' => $modeInfo['model_version'],
                'avg_score' => $avgScore,
                'attendance_rate' => $attendanceRate,
                'participation_score' => $participationScore,
                'composite_index' => null,
                'dominant_factor' => null,
            ];
        }

        $scoreVal = max(0.0, min(100.0, $avgScore));
        $attVal = max(0.0, min(100.0, $attendanceRate));
        $partVal = max(0.0, min(100.0, $participationScore));

        if ($this->isRandomForestActive()) {
            $rfResult = $this->evaluateRandomForest($scoreVal, $attVal, $partVal);
            if ($rfResult !== null) {
                return $rfResult;
            }
        }

        return $this->evaluateFuzzy($scoreVal, $attVal, $partVal);
    }

    /**
     * Evaluasi tahap awal: Fuzzy Mamdani (27 aturan, AND=min, agregasi=max, defuzzifikasi centroid 0–100 step 1).
     */
    public function evaluateFuzzy(float $avgScore, float $attendanceRate, float $participationScore): array
    {
        $avgScore = max(0.0, min(100.0, $avgScore));
        $attendanceRate = max(0.0, min(100.0, $attendanceRate));
        $participationScore = max(0.0, min(100.0, $participationScore));

        $muNilai = [
            'Rendah' => $this->trapezoid($avgScore, 0, 0, 60, 75),
            'Sedang' => $this->triangle($avgScore, 60, 75, 85),
            'Tinggi' => $this->trapezoid($avgScore, 75, 85, 100, 100),
        ];
        $muHadir = [
            'Rendah' => $this->trapezoid($attendanceRate, 0, 0, 70, 80),
            'Sedang' => $this->triangle($attendanceRate, 70, 80, 90),
            'Tinggi' => $this->trapezoid($attendanceRate, 80, 90, 100, 100),
        ];
        $muPart = [
            'Rendah' => $this->trapezoid($participationScore, 0, 0, 50, 65),
            'Sedang' => $this->triangle($participationScore, 50, 65, 80),
            'Tinggi' => $this->trapezoid($participationScore, 65, 80, 100, 100),
        ];

        $points = ['Rendah' => 2, 'Sedang' => 1, 'Tinggi' => 0];
        $agg = ['Rendah' => 0.0, 'Sedang' => 0.0, 'Tinggi' => 0.0];

        foreach (self::CLASSES as $nTerm) {
            foreach (self::CLASSES as $kTerm) {
                foreach (self::CLASSES as $pTerm) {
                    $alpha = min($muNilai[$nTerm], $muHadir[$kTerm], $muPart[$pTerm]);
                    if ($alpha <= 0.0) {
                        continue;
                    }
                    $totalPts = $points[$nTerm] + $points[$kTerm] + $points[$pTerm];
                    $outClass = $totalPts <= 1 ? 'Rendah' : ($totalPts <= 3 ? 'Sedang' : 'Tinggi');
                    if ($alpha > $agg[$outClass]) {
                        $agg[$outClass] = $alpha;
                    }
                }
            }
        }

        // Defuzzifikasi centroid: sampling z = 0..100 step 1
        $numerator = 0.0;
        $denominator = 0.0;
        for ($z = 0; $z <= 100; $z++) {
            $muLow = min($agg['Rendah'], $this->trapezoid((float) $z, 0, 0, 25, 45));
            $muMed = min($agg['Sedang'], $this->triangle((float) $z, 30, 50, 70));
            $muHigh = min($agg['Tinggi'], $this->trapezoid((float) $z, 55, 75, 100, 100));
            $muZ = max($muLow, $muMed, $muHigh);
            $numerator += $z * $muZ;
            $denominator += $muZ;
        }

        $fuzzyScore = $denominator > 0.0 ? round($numerator / $denominator, 2) : 0.0;

        if ($fuzzyScore < 40.0) {
            $riskLevel = 'Rendah';
            $badge = 'emerald';
        } elseif ($fuzzyScore < 65.0) {
            $riskLevel = 'Sedang';
            $badge = 'amber';
        } else {
            $riskLevel = 'Tinggi';
            $badge = 'rose';
        }

        [$dominantFactor, $recommendation] = $this->buildFuzzyRecommendation(
            $riskLevel,
            $muNilai['Rendah'],
            $muHadir['Rendah'],
            $muPart['Rendah'],
            $avgScore,
            $attendanceRate,
            $participationScore
        );

        return [
            'insufficient_data' => false,
            'risk_level' => $riskLevel,
            'risk_badge' => $badge,
            'score' => $fuzzyScore,
            'probability' => null,
            'probabilities' => null,
            'recommendation' => $recommendation,
            'method' => 'Fuzzy Mamdani',
            'model_version' => self::FUZZY_VERSION,
            'avg_score' => round($avgScore, 1),
            'attendance_rate' => round($attendanceRate, 1),
            'participation_score' => round($participationScore, 1),
            'composite_index' => $fuzzyScore,
            'dominant_factor' => $dominantFactor,
            'memberships' => [
                'nilai' => $muNilai,
                'kehadiran' => $muHadir,
                'partisipasi' => $muPart,
                'aggregated' => $agg,
            ],
        ];
    }

    /**
     * Melatih dan mengevaluasi Random Forest (Rubix ML, 100 pohon, Gini, split stratified 80/20, seed tetap).
     * Model hanya diaktifkan jika:
     * 1) total >= 300 dan tiap kelas >= 50
     * 2) macro F1 Random Forest >= macro F1 Fuzzy Mamdani pada data uji yang sama.
     */
    public function trainAndEvaluateRandomForest(array $labeledSamples, int $seed = self::RF_SEED): array
    {
        $summary = $this->summarizeTrainingData($labeledSamples);

        if (!$summary['eligible']) {
            return [
                'trained' => false,
                'activated' => false,
                'reason' => "Syarat minimum belum terpenuhi: butuh minimal " . self::MIN_TOTAL_SAMPLES . " data berlabel dan " . self::MIN_PER_CLASS . " per kelas.",
                'summary' => $summary,
            ];
        }

        // Stratified 80/20 split deterministik dengan seed tetap
        $byClass = ['Rendah' => [], 'Sedang' => [], 'Tinggi' => []];
        foreach ($labeledSamples as $row) {
            $lbl = $row['final_risk_level'] ?? '';
            if (!isset($byClass[$lbl])) {
                continue;
            }
            if (!isset($row['avg_score'], $row['attendance_rate'], $row['participation_score'])) {
                continue;
            }
            $byClass[$lbl][] = [
                'features' => [
                    (float) $row['avg_score'],
                    (float) $row['attendance_rate'],
                    (float) $row['participation_score'],
                ],
                'label' => $lbl,
            ];
        }

        $trainX = [];
        $trainY = [];
        $testX = [];
        $testY = [];

        foreach (self::CLASSES as $idx => $cls) {
            $bucket = $this->seededShuffle($byClass[$cls], $seed + $idx * 101);
            $testCount = max(1, (int) round(count($bucket) * 0.2));
            $testSlice = array_slice($bucket, 0, $testCount);
            $trainSlice = array_slice($bucket, $testCount);

            foreach ($trainSlice as $item) {
                $trainX[] = $item['features'];
                $trainY[] = $item['label'];
            }
            foreach ($testSlice as $item) {
                $testX[] = $item['features'];
                $testY[] = $item['label'];
            }
        }

        // Median fitur pada kelompok Risiko Rendah (untuk rekomendasi berbasis penurunan probabilitas)
        $lowRiskMedians = $this->computeLowRiskMedians($trainX, $trainY);

        // Latih Rubix ML RandomForest (100 pohon ClassificationTree berbasis Gini) dengan seed tetap
        mt_srand($seed);
        $estimator = new RandomForest(
            new ClassificationTree(10, 3, 1e-7, null, null),
            100,
            0.3,
            true
        );
        $trainDataset = new Labeled($trainX, $trainY);
        $estimator->train($trainDataset);

        $testDataset = new Unlabeled($testX);
        $rfPreds = $estimator->predict($testDataset);

        $fuzzyPreds = [];
        foreach ($testX as $feat) {
            $fuzzyPreds[] = $this->evaluateFuzzy($feat[0], $feat[1], $feat[2])['risk_level'];
        }

        $rfEval = $this->evaluatePredictions($testY, $rfPreds);
        $fuzzyEval = $this->evaluatePredictions($testY, $fuzzyPreds);

        $activated = $rfEval['macro_f1'] >= $fuzzyEval['macro_f1'];
        $version = 'rf-rubix-' . Carbon::now()->format('Ymd-His');

        $dir = dirname($this->modelPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($activated) {
            $persister = new Filesystem($this->modelPath);
            $persistent = new PersistentModel($estimator, $persister);
            $persistent->save();
            $this->loadedModel = $persistent;
        }

        $meta = [
            'active' => $activated,
            'method' => $activated ? 'Random Forest' : 'Fuzzy Mamdani',
            'model_version' => $activated ? $version : self::FUZZY_VERSION,
            'candidate_version' => $version,
            'trained_at' => Carbon::now()->toIso8601String(),
            'seed' => $seed,
            'trees' => 100,
            'criterion' => 'Gini',
            'split' => 'stratified_80_20',
            'train_size' => count($trainY),
            'test_size' => count($testY),
            'summary' => $summary,
            'low_risk_medians' => $lowRiskMedians,
            'rf_metrics' => $rfEval,
            'fuzzy_metrics' => $fuzzyEval,
        ];

        file_put_contents(
            $this->metaPath,
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
        $this->cachedMeta = $meta;

        return [
            'trained' => true,
            'activated' => $activated,
            'reason' => $activated
                ? 'Model Random Forest aktif karena macro F1 lebih tinggi atau setara dengan Fuzzy Mamdani.'
                : 'Model Random Forest tidak diaktifkan karena macro F1 masih di bawah Fuzzy Mamdani; sistem tetap menggunakan Fuzzy Mamdani.',
            'meta' => $meta,
        ];
    }

    public function summarizeTrainingData(array $labeledSamples): array
    {
        $counts = ['Rendah' => 0, 'Sedang' => 0, 'Tinggi' => 0];
        $validTotal = 0;
        foreach ($labeledSamples as $row) {
            $lbl = $row['final_risk_level'] ?? '';
            if (isset($counts[$lbl]) && isset($row['avg_score'], $row['attendance_rate'], $row['participation_score'])) {
                $counts[$lbl]++;
                $validTotal++;
            }
        }

        $eligible = $validTotal >= self::MIN_TOTAL_SAMPLES
            && $counts['Rendah'] >= self::MIN_PER_CLASS
            && $counts['Sedang'] >= self::MIN_PER_CLASS
            && $counts['Tinggi'] >= self::MIN_PER_CLASS;

        return [
            'total' => $validTotal,
            'min_total' => self::MIN_TOTAL_SAMPLES,
            'min_per_class' => self::MIN_PER_CLASS,
            'counts' => $counts,
            'eligible' => $eligible,
        ];
    }

    public function getModelMeta(): ?array
    {
        if ($this->cachedMeta !== null) {
            return $this->cachedMeta;
        }
        if (!file_exists($this->metaPath)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($this->metaPath), true);
        $this->cachedMeta = is_array($decoded) ? $decoded : null;
        return $this->cachedMeta;
    }

    public function isRandomForestActive(): bool
    {
        $meta = $this->getModelMeta();
        return !empty($meta['active']) && file_exists($this->modelPath);
    }

    public function getActiveModeInfo(): array
    {
        if ($this->isRandomForestActive()) {
            $meta = $this->getModelMeta();
            return [
                'method' => 'Random Forest',
                'model_version' => $meta['model_version'] ?? 'rf-rubix',
                'active_rf' => true,
            ];
        }
        return [
            'method' => 'Fuzzy Mamdani',
            'model_version' => self::FUZZY_VERSION,
            'active_rf' => false,
        ];
    }

    public function evaluatePredictions(array $yTrue, array $yPred): array
    {
        $matrix = [];
        foreach (self::CLASSES as $actual) {
            $matrix[$actual] = ['Rendah' => 0, 'Sedang' => 0, 'Tinggi' => 0];
        }
        $total = count($yTrue);
        $correct = 0;
        for ($i = 0; $i < $total; $i++) {
            $a = $yTrue[$i];
            $p = $yPred[$i];
            if (isset($matrix[$a][$p])) {
                $matrix[$a][$p]++;
            }
            if ($a === $p) {
                $correct++;
            }
        }

        $perClass = [];
        $f1Sum = 0.0;
        foreach (self::CLASSES as $cls) {
            $tp = $matrix[$cls][$cls];
            $fp = 0;
            $fn = 0;
            foreach (self::CLASSES as $other) {
                if ($other !== $cls) {
                    $fp += $matrix[$other][$cls];
                    $fn += $matrix[$cls][$other];
                }
            }
            $precision = ($tp + $fp) > 0 ? $tp / ($tp + $fp) : 0.0;
            $recall = ($tp + $fn) > 0 ? $tp / ($tp + $fn) : 0.0;
            $f1 = ($precision + $recall) > 0 ? (2 * $precision * $recall) / ($precision + $recall) : 0.0;
            $f1Sum += $f1;
            $perClass[$cls] = [
                'precision' => round($precision, 4),
                'recall' => round($recall, 4),
                'f1' => round($f1, 4),
                'support' => $tp + $fn,
            ];
        }

        return [
            'accuracy' => $total > 0 ? round($correct / $total, 4) : 0.0,
            'macro_f1' => round($f1Sum / count(self::CLASSES), 4),
            'per_class' => $perClass,
            'confusion_matrix' => $matrix,
        ];
    }

    private function evaluateRandomForest(float $avgScore, float $attendanceRate, float $participationScore): ?array
    {
        try {
            if ($this->loadedModel === null) {
                $this->loadedModel = PersistentModel::load(new Filesystem($this->modelPath));
            }
            $dataset = new Unlabeled([[$avgScore, $attendanceRate, $participationScore]]);
            $pred = $this->loadedModel->predict($dataset)[0];
            $proba = $this->loadedModel->proba($dataset)[0];
        } catch (\Throwable) {
            return null;
        }

        $meta = $this->getModelMeta() ?? [];
        $medians = $meta['low_risk_medians'] ?? ['nilai' => 88.0, 'kehadiran' => 95.0, 'partisipasi' => 88.0];
        $badge = match ($pred) {
            'Tinggi' => 'rose',
            'Sedang' => 'amber',
            default => 'emerald',
        };

        $riskProb = round(($proba['Tinggi'] ?? 0.0) + 0.5 * ($proba['Sedang'] ?? 0.0), 4);
        $predProb = round((float) ($proba[$pred] ?? 0.0), 4);

        [$dominantFactor, $recommendation] = $this->buildRfRecommendation(
            $pred,
            $riskProb,
            $avgScore,
            $attendanceRate,
            $participationScore,
            $medians
        );

        return [
            'insufficient_data' => false,
            'risk_level' => $pred,
            'risk_badge' => $badge,
            'score' => round($riskProb * 100, 2),
            'probability' => $predProb,
            'probabilities' => [
                'Rendah' => round((float) ($proba['Rendah'] ?? 0.0), 4),
                'Sedang' => round((float) ($proba['Sedang'] ?? 0.0), 4),
                'Tinggi' => round((float) ($proba['Tinggi'] ?? 0.0), 4),
            ],
            'recommendation' => $recommendation,
            'method' => 'Random Forest',
            'model_version' => $meta['model_version'] ?? 'rf-rubix',
            'avg_score' => round($avgScore, 1),
            'attendance_rate' => round($attendanceRate, 1),
            'participation_score' => round($participationScore, 1),
            'composite_index' => round($riskProb * 100, 1),
            'dominant_factor' => $dominantFactor,
        ];
    }

    private function buildRfRecommendation(
        string $riskLevel,
        float $baseRiskProb,
        float $avgScore,
        float $attendanceRate,
        float $participationScore,
        array $medians
    ): array {
        if ($riskLevel === 'Rendah') {
            return ['none', 'Pertahankan capaian akademik, kedisiplinan kehadiran, dan keaktifan belajar saat ini.'];
        }

        $candidates = [
            'nilai' => [$medians['nilai'] ?? 88.0, $attendanceRate, $participationScore],
            'kehadiran' => [$avgScore, $medians['kehadiran'] ?? 95.0, $participationScore],
            'partisipasi' => [$avgScore, $attendanceRate, $medians['partisipasi'] ?? 88.0],
        ];
        $rawInputs = ['nilai' => $avgScore, 'kehadiran' => $attendanceRate, 'partisipasi' => $participationScore];

        $bestFactor = 'nilai';
        $bestDrop = -INF;
        foreach ($candidates as $factor => $features) {
            $p = $this->loadedModel->proba(new Unlabeled([$features]))[0];
            $newRisk = ($p['Tinggi'] ?? 0.0) + 0.5 * ($p['Sedang'] ?? 0.0);
            $drop = $baseRiskProb - $newRisk;
            if ($drop > $bestDrop + 1e-9) {
                $bestDrop = $drop;
                $bestFactor = $factor;
            } elseif (abs($drop - $bestDrop) <= 1e-9 && $rawInputs[$factor] < $rawInputs[$bestFactor]) {
                $bestFactor = $factor;
            }
        }

        return [$bestFactor, $this->factorRecommendationText($bestFactor)];
    }

    private function buildFuzzyRecommendation(
        string $riskLevel,
        float $muLowNilai,
        float $muLowHadir,
        float $muLowPart,
        float $avgScore,
        float $attendanceRate,
        float $participationScore
    ): array {
        if ($riskLevel === 'Rendah') {
            return ['none', 'Pertahankan capaian akademik, kedisiplinan kehadiran, dan keaktifan belajar saat ini.'];
        }

        $lowMus = ['nilai' => $muLowNilai, 'kehadiran' => $muLowHadir, 'partisipasi' => $muLowPart];
        $maxMu = max($lowMus);

        if ($maxMu > 0.0) {
            $topFactors = array_keys(array_filter($lowMus, fn ($v) => abs($v - $maxMu) < 1e-9));
            if (count($topFactors) === 1) {
                return [$topFactors[0], $this->factorRecommendationText($topFactors[0])];
            }
        }

        // Seri atau semua nol -> pilih nilai input terendah; jika masih seri, urutan: nilai, kehadiran, partisipasi
        $inputs = ['nilai' => $avgScore, 'kehadiran' => $attendanceRate, 'partisipasi' => $participationScore];
        $minVal = min($inputs);
        foreach (['nilai', 'kehadiran', 'partisipasi'] as $factor) {
            if (abs($inputs[$factor] - $minVal) < 1e-9) {
                return [$factor, $this->factorRecommendationText($factor)];
            }
        }

        return ['nilai', $this->factorRecommendationText('nilai')];
    }

    private function factorRecommendationText(string $factor): string
    {
        return match ($factor) {
            'kehadiran' => 'Evaluasi kendala kehadiran bersama siswa dan orang tua agar kehadiran kembali stabil.',
            'partisipasi' => 'Dorong keterlibatan aktif siswa dalam diskusi kelas dan sesi praktikum.',
            default => 'Fokus pada penguatan materi dan latihan soal terarah untuk meningkatkan nilai akademik.',
        };
    }

    private function triangle(float $x, float $a, float $b, float $c): float
    {
        if ($x <= $a || $x >= $c) {
            return 0.0;
        }
        if (abs($x - $b) < 1e-9) {
            return 1.0;
        }
        if ($x < $b) {
            return ($b - $a) > 0 ? ($x - $a) / ($b - $a) : 0.0;
        }
        return ($c - $b) > 0 ? ($c - $x) / ($c - $b) : 0.0;
    }

    private function trapezoid(float $x, float $a, float $b, float $c, float $d): float
    {
        // Left shoulder (a == b)
        if ($a == $b && $x <= $b) {
            return 1.0;
        }
        // Right shoulder (c == d)
        if ($c == $d && $x >= $c) {
            return 1.0;
        }
        if ($x <= $a || $x >= $d) {
            return 0.0;
        }
        if ($x >= $b && $x <= $c) {
            return 1.0;
        }
        if ($x < $b) {
            return ($b - $a) > 0 ? ($x - $a) / ($b - $a) : 1.0;
        }
        return ($d - $c) > 0 ? ($d - $x) / ($d - $c) : 1.0;
    }

    private function seededShuffle(array $items, int $seed): array
    {
        $items = array_values($items);
        mt_srand($seed);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }

    private function computeLowRiskMedians(array $trainX, array $trainY): array
    {
        $cols = [[], [], []];
        foreach ($trainY as $i => $lbl) {
            if ($lbl === 'Rendah') {
                $cols[0][] = $trainX[$i][0];
                $cols[1][] = $trainX[$i][1];
                $cols[2][] = $trainX[$i][2];
            }
        }
        $median = function (array $vals, float $fallback): float {
            if (empty($vals)) {
                return $fallback;
            }
            sort($vals);
            $n = count($vals);
            $mid = intdiv($n, 2);
            return $n % 2 === 1 ? (float) $vals[$mid] : ($vals[$mid - 1] + $vals[$mid]) / 2.0;
        };

        return [
            'nilai' => round($median($cols[0], 88.0), 2),
            'kehadiran' => round($median($cols[1], 95.0), 2),
            'partisipasi' => round($median($cols[2], 88.0), 2),
        ];
    }
}
